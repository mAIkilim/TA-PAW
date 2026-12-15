<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            // NULL for historical orders; their codes and financial snapshots stay unchanged.
            $table->char('booking_key_hash', 64)->nullable()->unique();
            $table->char('booking_fingerprint', 64)->nullable();
            $table->json('booking_response')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropUnique(['booking_key_hash']);
            $table->dropColumn(['booking_key_hash', 'booking_fingerprint', 'booking_response']);
        });
    }
};
