<?php

namespace App\Services;

use App\Models\Pesanan;

final class SalesReport
{
    public function data(array $filters): array
    {
        $orders = Pesanan::with('konser', 'ticketType')
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['dari'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['sampai'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()->orderByDesc('id')->get();

        return ['daftarPesanan' => $orders, 'totalPesanan' => $orders->count(),
            'pendapatan' => (int) $orders->where('status', Pesanan::LUNAS)->sum('total'),
            'perStatus' => $orders->countBy('status'), 'filters' => $filters];
    }
}
