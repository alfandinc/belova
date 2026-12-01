<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat HNA / HPP (modal) per obat: written whenever erm_obat.hna / hpp changes (faktur approve, hitung ulang, ...).
 * The current values are stored as "saldo awal" so the first change has something to compare with.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erm_obat_hna_riwayat')) {
            Schema::create('erm_obat_hna_riwayat', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('obat_id');
                $table->string('sumber', 20); // awal, faktur, hitung_ulang, perintah, lainnya
                $table->date('tanggal');      // faktur received date, otherwise the day of the change
                $table->decimal('hna_lama', 20, 2)->nullable();
                $table->decimal('hna_baru', 20, 2)->nullable();
                $table->decimal('hpp_lama', 20, 2)->nullable();
                $table->decimal('hpp_baru', 20, 2)->nullable();
                $table->string('ref_type', 40)->nullable();
                $table->unsignedBigInteger('ref_id')->nullable();
                $table->text('keterangan')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['obat_id', 'id']);
                $table->foreign('obat_id')->references('id')->on('erm_obat')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (DB::table('erm_obat_hna_riwayat')->exists()) {
            return;
        }
        $now = now();
        DB::table('erm_obat')
            ->where(fn ($q) => $q->where('hna', '>', 0)->orWhere('hpp', '>', 0))
            ->orderBy('id')
            ->select('id', 'hna', 'hpp')
            ->chunk(500, function ($rows) use ($now) {
                DB::table('erm_obat_hna_riwayat')->insert($rows->map(fn ($o) => [
                    'obat_id' => $o->id,
                    'sumber' => 'awal',
                    'tanggal' => $now->toDateString(),
                    'hna_baru' => $o->hna,
                    'hpp_baru' => $o->hpp,
                    'keterangan' => 'HNA / HPP saat riwayat mulai dicatat',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('erm_obat_hna_riwayat');
    }
};
