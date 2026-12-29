<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stok opname items: who counted the obat and when (two people counting together see each other's numbers),
 * and the HPP at Submit so the rupiah value of a finished opname no longer follows later price changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $kolom = fn (string $nama) => Schema::hasColumn('erm_stok_opname_items', $nama);

        Schema::table('erm_stok_opname_items', function (Blueprint $table) use ($kolom) {
            if (!$kolom('dihitung_oleh')) {
                $table->unsignedBigInteger('dihitung_oleh')->nullable()->after('selisih');
            }
            if (!$kolom('dihitung_at')) {
                $table->timestamp('dihitung_at')->nullable()->after('dihitung_oleh');
            }
            if (!$kolom('hpp')) {
                $table->decimal('hpp', 15, 2)->nullable()->after('dihitung_at');
            }
        });

        // The HPP at the time of older opnames is not known: they keep the value they show today from now on
        DB::statement("UPDATE erm_stok_opname_items i
            JOIN erm_stok_opname s ON s.id = i.stok_opname_id AND s.status = 'selesai'
            JOIN erm_obat o ON o.id = i.obat_id
            SET i.hpp = COALESCE(o.hpp, 0)
            WHERE i.hpp IS NULL");
    }

    public function down(): void
    {
        Schema::table('erm_stok_opname_items', function (Blueprint $table) {
            $table->dropColumn(['dihitung_oleh', 'dihitung_at', 'hpp']);
        });
    }
};
