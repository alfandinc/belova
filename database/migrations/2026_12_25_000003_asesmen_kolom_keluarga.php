<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fields the asesmen forms already ask for but had no column, so they were lost on save:
 * dokter: nama keluarga yang diedukasi; perawat: hubungan dengan keluarga. Only adds two nullable columns.
 */
return new class extends Migration {
    private const KOLOM = [
        'erm_asesmen_penunjang' => ['nama_keluarga', 'edukasi_3'],
        'erm_asesmen_perawats' => ['hubungan_keluarga', 'riwayat_psikososial'],
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => [$kolom, $setelah]) {
            if (!Schema::hasColumn($tabel, $kolom)) {
                Schema::table($tabel, fn (Blueprint $table) => $table->string($kolom)->nullable()->after($setelah));
            }
        }
    }

    public function down(): void
    {
        foreach (self::KOLOM as $tabel => [$kolom]) {
            if (Schema::hasColumn($tabel, $kolom)) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn($kolom));
            }
        }
    }
};
