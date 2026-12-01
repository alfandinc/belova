<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat harga Master Pembelian (erm_master_faktur).
 * - erm_master_faktur_batch: one save (penawaran, update massal, upload Excel, faktur approve, edit, pembatalan),
 *   with the tanggal the price went up (typed by the user) next to the system timestamp.
 * - erm_master_faktur_riwayat: per obat + pemasok, harga / diskon / isi per box before and after.
 * The current prices are stored as "saldo awal" (one batch per pemasok) so later changes have a starting point.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erm_master_faktur_batch')) {
            Schema::create('erm_master_faktur_batch', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pemasok_id')->nullable()->index();
                $table->string('sumber', 20);
                $table->date('tanggal_berlaku')->index();
                $table->text('keterangan')->nullable();
                $table->string('nama_file')->nullable();
                $table->unsignedInteger('jumlah_item')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('batal_dari_batch_id')->nullable(); // set on a 'batal' batch: the batch it undid
                $table->timestamp('dibatalkan_at')->nullable();
                $table->unsignedBigInteger('dibatalkan_by')->nullable();
                $table->timestamps();

                $table->foreign('pemasok_id')->references('id')->on('erm_pemasok')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('dibatalkan_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('erm_master_faktur_riwayat')) {
            Schema::create('erm_master_faktur_riwayat', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id');
                $table->unsignedBigInteger('master_faktur_id')->nullable()->index(); // no FK: the row may be deleted later
                $table->unsignedBigInteger('obat_id');
                $table->unsignedBigInteger('pemasok_id');
                $table->string('aksi', 10); // awal, buat, ubah, hapus
                $table->decimal('harga_lama', 20, 2)->nullable();
                $table->decimal('harga_baru', 20, 2)->nullable();
                $table->decimal('diskon_lama', 20, 2)->nullable();
                $table->decimal('diskon_baru', 20, 2)->nullable();
                $table->string('diskon_type_lama', 10)->nullable();
                $table->string('diskon_type_baru', 10)->nullable();
                $table->integer('qty_per_box_lama')->nullable();
                $table->integer('qty_per_box_baru')->nullable();
                $table->timestamps();

                $table->index(['obat_id', 'pemasok_id']);
                $table->foreign('batch_id')->references('id')->on('erm_master_faktur_batch')->cascadeOnDelete();
                $table->foreign('obat_id')->references('id')->on('erm_obat')->cascadeOnDelete();
                $table->foreign('pemasok_id')->references('id')->on('erm_pemasok')->cascadeOnDelete();
            });
        }

        $this->saldoAwal();
    }

    private function saldoAwal(): void
    {
        if (DB::table('erm_master_faktur_riwayat')->exists()) {
            return;
        }

        $now = now();
        $pemasokIds = DB::table('erm_master_faktur')->distinct()->pluck('pemasok_id');
        foreach ($pemasokIds as $pemasokId) {
            $rows = DB::table('erm_master_faktur')->where('pemasok_id', $pemasokId)->orderBy('id')->get();
            $batchId = DB::table('erm_master_faktur_batch')->insertGetId([
                'pemasok_id' => $pemasokId,
                'sumber' => 'awal',
                'tanggal_berlaku' => $now->toDateString(),
                'keterangan' => 'Harga saat riwayat harga mulai dicatat',
                'jumlah_item' => $rows->count(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($rows->chunk(500) as $chunk) {
                DB::table('erm_master_faktur_riwayat')->insert($chunk->map(fn ($r) => [
                    'batch_id' => $batchId,
                    'master_faktur_id' => $r->id,
                    'obat_id' => $r->obat_id,
                    'pemasok_id' => $r->pemasok_id,
                    'aksi' => 'awal',
                    'harga_baru' => $r->harga,
                    'diskon_baru' => $r->diskon,
                    'diskon_type_baru' => $r->diskon_type,
                    'qty_per_box_baru' => $r->qty_per_box,
                    // When the price was last set, as far as the system knows
                    'created_at' => $r->updated_at ?? $now,
                    'updated_at' => $now,
                ])->values()->all());
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erm_master_faktur_riwayat');
        Schema::dropIfExists('erm_master_faktur_batch');
    }
};
