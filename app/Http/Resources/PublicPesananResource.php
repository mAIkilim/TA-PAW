<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'kode_pesanan' => $this->kode_pesanan,
            'konser' => $this->konser?->nama,
            'jenis_tiket' => $this->ticketType?->nama,
            'jumlah' => (int) $this->jumlah,
            'harga_satuan' => (int) $this->harga_satuan,
            'total' => (int) $this->total,
            'status' => $this->status,
            'dibuat' => $this->created_at?->toDateTimeString(),
        ];
    }
}
