<?php

namespace App\Services;

use App\Models\{ActivityLog, Konser, Pesanan, Promotor, TicketType, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityLogService
{
    public const LABELS = [
        'concert.created' => 'Konser dibuat', 'concert.updated' => 'Konser diubah', 'concert.deleted' => 'Konser dihapus',
        'order.paid' => 'Pembayaran dikonfirmasi', 'order.cancelled' => 'Pesanan dibatalkan',
        'ticket_type.created' => 'Kategori dibuat', 'ticket_type.updated' => 'Kategori diubah', 'ticket_type.deleted' => 'Kategori dihapus',
        'promoter.created' => 'Promotor dibuat', 'promoter.updated' => 'Promotor diubah', 'promoter.deleted' => 'Promotor dihapus',
    ];

    private const SUBJECTS = [Konser::class => 'concert', Pesanan::class => 'order', TicketType::class => 'ticket_type', Promotor::class => 'promoter'];
    private const FIELDS = [
        'concert' => ['nama', 'promotor_id', 'kota', 'harga', 'tanggal'],
        'order' => ['konser_id', 'ticket_type_id', 'jumlah', 'harga_satuan', 'total', 'status'],
        'ticket_type' => ['konser_id', 'nama', 'harga', 'sisa'],
        'promoter' => ['nama'],
    ];

    public function snapshot(Model $subject): array
    {
        $type = self::SUBJECTS[$subject::class] ?? throw new \InvalidArgumentException('Unsupported activity subject.');
        $data = [];
        foreach (self::FIELDS[$type] as $field) {
            $value = $subject->getAttribute($field);
            $data[$field] = in_array($field, ['nama', 'kota', 'tanggal', 'status'], true)
                ? ($value === null ? null : (string) $value) : ($value === null ? null : (int) $value);
        }
        return $data;
    }

    public function record(string $action, Model $subject, array $before = []): void
    {
        $actor = Auth::user();
        if (! $actor instanceof User) return; // Anonymous booking and CLI seed/migration do not generate admin history.
        $type = self::SUBJECTS[$subject::class] ?? null;
        if (! isset(self::LABELS[$action]) || ! str_starts_with($action, $type.'.')) {
            throw new \InvalidArgumentException('Invalid activity action.');
        }
        if (DB::transactionLevel() < 1) throw new \LogicException('Activities require the domain transaction.');

        $after = $this->snapshot($subject);
        $changes = [];
        foreach (self::FIELDS[$type] as $field) {
            if (array_key_exists($field, $before) && $before[$field] !== $after[$field]) {
                $changes[$field] = ['before' => $before[$field], 'after' => $after[$field]];
            }
        }
        // Track meaningful free-text/contact changes without storing their sensitive values.
        $privateFields = $type === 'concert' ? ['deskripsi'] : ($type === 'promoter' ? ['kontak'] : []);
        $redacted = array_values(array_filter($privateFields, fn ($field) => $subject->wasChanged($field)));
        if (str_ends_with($action, '.updated') && ! $changes && ! $redacted) return;
        if ($type === 'order' && (($changes['status']['before'] ?? null) !== Pesanan::MENUNGGU_BAYAR
            || ($changes['status']['after'] ?? null) !== ($action === 'order.paid' ? Pesanan::LUNAS : Pesanan::BATAL))) {
            throw new \LogicException('Invalid activity status transition.');
        }

        $name = $type === 'order' ? 'Pesanan #'.$subject->getKey() : ($after['nama'].' (#'.$subject->getKey().')');
        $description = self::LABELS[$action].': '.$name.'.';
        if ($changes || $redacted) $description .= ' Kolom: '.implode(', ', [...array_keys($changes), ...$redacted]).'.';
        (new ActivityLog)->forceFill([
            'user_id' => $actor->getKey(), 'actor_name' => $actor->name, 'action' => $action,
            'subject_type' => $type, 'subject_id' => $subject->getKey(), 'description' => $description,
            'metadata' => ['subject' => $after, 'changes' => $changes, 'redacted_changed_fields' => $redacted],
            'created_at' => now(),
        ])->saveOrFail();
    }
}
