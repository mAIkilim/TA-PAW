<?php

namespace App\Services;

use App\Http\Resources\PublicPesananResource;
use App\Models\Konser;
use App\Models\Pesanan;
use App\Models\TicketType;
use App\Support\BookingAction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PesananService
{
    public function __construct(private ActivityLogService $activity) {}

    public function buat(Konser $konser, array $input): Pesanan
    {
        $data = BookingAction::canonical((int) $konser->id, $input);
        $keyHash = hash('sha256', $data['action_key']);
        $fingerprint = BookingAction::fingerprint($data);
        if ($existing = Pesanan::where('booking_key_hash', $keyHash)->first()) {
            return $this->replay($existing, $fingerprint);
        }

        // Parent -> category -> order. Different categories of one concert are
        // deliberately serialized as well, keeping its aggregate stock consistent.
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($konser, $data, $keyHash, $fingerprint) {
                    $parent = Konser::lockForUpdate()->findOrFail($konser->id);
                    if ($existing = Pesanan::where('booking_key_hash', $keyHash)->first()) {
                        return $this->replay($existing, $fingerprint);
                    }
                    $limit = (int) config('tiketwar.batas_pembelian_per_pesanan');
                    if ($data['jumlah'] > $limit) {
                        throw ValidationException::withMessages(['jumlah' => "Maksimal $limit tiket per pesanan."]);
                    }
                    $category = TicketType::where('konser_id', $parent->id)
                        ->whereKey($data['ticket_type_id'])->lockForUpdate()->first();
                    if (! $category) {
                        throw ValidationException::withMessages([
                            'ticket_type_id' => $parent->ticketTypes()->exists()
                                ? 'Jenis tiket ini tidak tersedia pada konser tersebut.'
                                : 'Konser ini belum memiliki jenis tiket.',
                        ]);
                    }
                    if ($data['jumlah'] > $category->sisa) {
                        throw ValidationException::withMessages(['jumlah' => "Sisa tiket {$category->nama} hanya {$category->sisa}."]);
                    }
                    $order = new Pesanan([
                        'konser_id' => $parent->id, 'ticket_type_id' => $category->id,
                        'nama_pemesan' => $data['nama_pemesan'], 'email' => $data['email'],
                        'jumlah' => $data['jumlah'], 'harga_satuan' => $category->harga,
                        'total' => $category->harga * $data['jumlah'], 'status' => Pesanan::MENUNGGU_BAYAR,
                    ]);
                    $order->forceFill(['booking_key_hash' => $keyHash, 'booking_fingerprint' => $fingerprint])->save();
                    $category->decrement('sisa', $data['jumlah']);
                    $order->load('konser', 'ticketType');
                    $snapshot = (new PublicPesananResource($order))->resolve();
                    $order->forceFill(['booking_response' => $snapshot])->save();

                    return $order->refresh();
                }, 5);
            } catch (UniqueConstraintViolationException $error) {
                // Read AFTER rollback: a same-key transaction on another concert
                // may have won the global unique constraint in the meantime.
                if ($existing = Pesanan::where('booking_key_hash', $keyHash)->first()) {
                    return $this->replay($existing, $fingerprint);
                }
                // A random order-code collision retries with a newly generated code.
                if ($attempt === 2) {
                    throw $error;
                }
            }
        }
        throw new \LogicException('Booking retry limit reached.');
    }

    private function replay(Pesanan $order, string $fingerprint): Pesanan
    {
        if (! hash_equals($order->booking_fingerprint ?? '', $fingerprint)) {
            throw new ConflictHttpException('Kunci aksi ini sudah digunakan untuk data pemesanan yang berbeda. Mulai pemesanan baru untuk pembelian yang berbeda.');
        }
        if (! is_array($order->booking_response)) {
            throw new ConflictHttpException('Hasil pemesanan belum dapat dipulihkan. Jangan mengganti kunci aksi; coba lagi.');
        }
        return $order;
    }

    public function bayar(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            Konser::lockForUpdate()->findOrFail($pesanan->konser_id);
            $order = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($order->status !== Pesanan::MENUNGGU_BAYAR) {
                return false;
            }
            $before = $this->activity->snapshot($order);
            $order->update(['status' => Pesanan::LUNAS]);
            $this->activity->record('order.paid', $order, $before);
            return true;
        }, 5);
    }

    public function batal(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            Konser::lockForUpdate()->findOrFail($pesanan->konser_id);
            $category = $pesanan->ticket_type_id
                ? TicketType::lockForUpdate()->find($pesanan->ticket_type_id) : null;
            $order = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($order->status !== Pesanan::MENUNGGU_BAYAR) {
                return false;
            }
            if (! $category || (int) $category->konser_id !== (int) $order->konser_id) {
                throw ValidationException::withMessages(['ticket_type_id' => 'Kategori pesanan historis tidak valid. Periksa referensinya sebelum membatalkan.']);
            }
            $category->increment('sisa', $order->jumlah);
            $before = $this->activity->snapshot($order);
            $order->update(['status' => Pesanan::BATAL]);
            $this->activity->record('order.cancelled', $order, $before);
            return true;
        }, 5);
    }
}
