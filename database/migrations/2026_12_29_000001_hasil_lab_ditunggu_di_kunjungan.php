<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan lab: does the pasien wait for the hasil and go back to the dokter (1), or go home and consult by
 * telemedicine (0)? One choice per kunjungan; null = not chosen (kunjungan before this column, or without lab).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('erm_visitations', 'hasil_lab_ditunggu')) {
            Schema::table('erm_visitations', function (Blueprint $table) {
                $table->boolean('hasil_lab_ditunggu')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('erm_visitations', 'hasil_lab_ditunggu')) {
            Schema::table('erm_visitations', function (Blueprint $table) {
                $table->dropColumn('hasil_lab_ditunggu');
            });
        }
    }
};
