<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    protected $fillable = [
        'konser_id',
        'nama',
        'harga',
        'sisa',
    ];

    protected static function booted(): void
    {
        $validate = function (TicketType $category) {
            if ($category->sisa < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['sisa' => 'Stok tiket tidak boleh negatif.']);
            }
        };
        static::saving($validate);
        static::updating($validate);
        // Application writes hold the parent lock via inventory/booking services.
        // Recompute after SQL mutation, never apply a cached model's stock delta.
        $sync = function (TicketType $category) {
            $sum = (int) static::where('konser_id', $category->konser_id)->sum('sisa');
            Konser::whereKey($category->konser_id)->update(['sisa' => $sum]);
        };
        static::created($sync);
        static::updated($sync);
        static::deleted($sync);
    }

    public function konser(): BelongsTo
    {
        return $this->belongsTo(Konser::class);
    }

    public function pesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }
}
