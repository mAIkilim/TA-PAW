<?php

namespace App\Http\Controllers;

use App\Http\Requests\PesananRequest;
use App\Models\Konser;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PesananController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    public function index(): View
    {
        $daftarPesanan = Pesanan::with('konser', 'ticketType')->latest()->get();

        return view('pesanan', compact('daftarPesanan'));
    }

    public function create(Konser $konser): View
    {
        $daftarTipe = $konser->ticketTypes()->orderBy('nama')->get();

        return view('pesanan-create', ['konser' => $konser, 'daftarTipe' => $daftarTipe, 'actionKey' => (string) Str::uuid()]);
    }

    public function store(PesananRequest $request, Konser $konser): RedirectResponse|Response
    {
        $data = $request->validated();

        try {
            $order = $this->layanan->buat($konser, $data);
        } catch (ConflictHttpException $error) {
            return response()->view('pesanan-conflict', compact('konser'), 409);
        }
        $request->session()->put('last_booking_code', $order->kode_pesanan);

        return redirect()->route('pesanan.konfirmasi');
    }

    public function bayar(Pesanan $pesanan): RedirectResponse
    {
        if (! $this->layanan->bayar($pesanan)) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Hanya pesanan menunggu bayar yang bisa dibayar.');
        }

        return redirect()->route('pesanan.index')
            ->with('success', 'Pesanan ditandai lunas.');
    }

    public function batal(Pesanan $pesanan): RedirectResponse
    {
        if (! $this->layanan->batal($pesanan)) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Hanya pesanan menunggu bayar yang bisa dibatalkan.');
        }

        return redirect()->route('pesanan.index')
            ->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }
}
