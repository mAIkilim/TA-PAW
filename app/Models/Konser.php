<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konser extends Model
{
    protected $fillable = [
        'promotor_id',
        'nama',
        'kota',
        'harga',
        'sisa',
        'tanggal',
        'deskripsi',
    ];

    public function promotor(): BelongsTo
    {
        return $this->belongsTo(Promotor::class);
    }

    public function pesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class);
    }

    public function hargaKatalog(): ?int
    {
        $categories = $this->relationLoaded('ticketTypes') ? $this->ticketTypes : $this->ticketTypes()->get();
        $available = $categories->where('sisa', '>', 0);
        $price = ($available->isNotEmpty() ? $available : $categories)->min('harga');

        return $price === null ? null : (int) $price;
    }
}
