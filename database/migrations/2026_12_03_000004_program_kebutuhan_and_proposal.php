<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Marketing, revised 2026-12-03 (before any deploy): the single anggaran / realisasi_biaya /
 * deskripsi columns are replaced by a list of needs (marketing_program_kebutuhan) and an attached proposal.
 * 2026_12_03_000003 already creates the final shape, so on a fresh database every step here is skipped;
 * it only brings a database that ran the first version of 000003 up to date (those columns were never used).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('marketing_programs')) {
            return;
        }

        Schema::table('marketing_programs', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_programs', 'proposal_path')) {
                $table->string('proposal_path', 255)->nullable()->after('pic_id');
            }
            if (!Schema::hasColumn('marketing_programs', 'proposal_nama')) {
                $table->string('proposal_nama', 255)->nullable()->after('proposal_path');
            }
        });

        foreach (['deskripsi', 'anggaran', 'realisasi_biaya'] as $col) {
            if (Schema::hasColumn('marketing_programs', $col)) {
                Schema::table('marketing_programs', fn (Blueprint $table) => $table->dropColumn($col));
            }
        }

        if (!Schema::hasTable('marketing_program_kebutuhan')) {
            Schema::create('marketing_program_kebutuhan', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('program_id');
                $table->string('kategori', 30);
                $table->string('nama', 150);
                $table->decimal('qty', 10, 2)->default(1);
                $table->string('satuan', 20)->nullable();
                $table->decimal('harga', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('realisasi', 15, 2)->nullable();
                $table->string('catatan', 255)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();

                $table->foreign('program_id')->references('id')->on('marketing_programs')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // nothing to undo separately: 2026_12_03_000003's down() drops the program tables
    }
};
