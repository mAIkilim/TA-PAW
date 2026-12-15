<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $invalid = DB::table('pesanans as p')->leftJoin('ticket_types as t', 'p.ticket_type_id', '=', 't.id')
            ->where(function ($query) {
                $query->whereNull('p.ticket_type_id')->orWhereNull('t.id')
                    ->orWhereColumn('p.konser_id', '<>', 't.konser_id');
            })->count();
        if ($invalid > 0) {
            throw new RuntimeException('Migration stopped: historical orders have missing or mismatched categories. Restore the correct references from verified records before retrying; no order data was changed.');
        }

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['ticket_type_id']);
            $table->foreign('ticket_type_id')->references('id')->on('ticket_types')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['ticket_type_id']);
            $table->foreign('ticket_type_id')->references('id')->on('ticket_types')->nullOnDelete();
        });
    }
};
