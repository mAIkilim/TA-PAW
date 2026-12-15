<?php

namespace Tests\Support;

use App\Models\Konser;
use App\Models\Promotor;
use App\Models\TicketType;
use Illuminate\Support\Str;

trait CreatesBookingFixtures
{
    private function concert(int $stock = 10): array
    {
        $promoter = Promotor::create(['nama' => 'Fixture promoter', 'kontak' => 'fixture@example.test']);
        $concert = Konser::create(['promotor_id' => $promoter->id, 'nama' => 'Fixture concert', 'kota' => 'Yogyakarta', 'harga' => 1, 'sisa' => 0, 'tanggal' => '2027-06-01']);
        $category = TicketType::create(['konser_id' => $concert->id, 'nama' => 'VIP', 'harga' => 200000, 'sisa' => $stock]);

        return [$concert, $category];
    }

    private function payload(TicketType $category, int $quantity = 2, ?string $key = null): array
    {
        return ['action_key' => $key ?? (string) Str::uuid(), 'ticket_type_id' => $category->id,
            'nama_pemesan' => 'Fixture buyer', 'email' => 'buyer@example.test', 'jumlah' => $quantity];
    }
}
