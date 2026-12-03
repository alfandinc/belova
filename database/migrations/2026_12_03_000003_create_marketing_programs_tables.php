<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Marketing (Rencana Tahunan): a campaign of ONE business unit with several targets,
 * linked promo / event / content plan, approved by Manager / Head Manager / Ceo.
 * Status & approval history goes to the existing marketing_status_logs (polymorphic).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('marketing_programs')) {
            Schema::create('marketing_programs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('nama', 150);
                $table->string('tujuan', 30);                       // akuisisi / retensi / awareness / penjualan / lainnya
                $table->string('brand', 100);                       // one business unit (ContentPlanController::brandOptions value)
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->unsignedBigInteger('pic_id')->nullable();
                // anggaran = sum of marketing_program_kebutuhan; the plan itself is the attached proposal
                $table->string('proposal_path', 255)->nullable();   // private file (local disk)
                $table->string('proposal_nama', 255)->nullable();   // original file name, used on download
                $table->string('status', 20)->default('draft');     // draft, diajukan, disetujui, ditolak, berjalan, selesai, batal
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->text('evaluasi')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('status');
                $table->index('brand');
                $table->index(['tanggal_mulai', 'tanggal_selesai']);
            });
        }

        if (!Schema::hasTable('marketing_program_targets')) {
            Schema::create('marketing_program_targets', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('program_id');
                $table->string('metrik', 30);                       // pasien_baru, kunjungan, konten_terbit, pasien_event (otomatis) / leads, reach, followers, omset, lainnya (manual)
                $table->string('label', 100)->nullable();           // nama bebas untuk metrik "lainnya"
                $table->decimal('target', 15, 2);
                $table->string('satuan', 20)->nullable();
                $table->decimal('realisasi_manual', 15, 2)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();

                $table->foreign('program_id')->references('id')->on('marketing_programs')->cascadeOnDelete();
            });
        }

        $this->createKebutuhan();

        if (!Schema::hasTable('marketing_program_links')) {
            Schema::create('marketing_program_links', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('program_id');
                $table->string('linkable_type', 20);                // promo / event
                $table->unsignedBigInteger('linkable_id');
                $table->timestamps();

                $table->foreign('program_id')->references('id')->on('marketing_programs')->cascadeOnDelete();
                $table->unique(['program_id', 'linkable_type', 'linkable_id'], 'mpl_program_link_unique');
                $table->index(['linkable_type', 'linkable_id'], 'mpl_linkable_index');
            });
        }

        if (Schema::hasTable('marketing_content_plans') && !Schema::hasColumn('marketing_content_plans', 'program_id')) {
            Schema::table('marketing_content_plans', function (Blueprint $table) {
                $table->unsignedBigInteger('program_id')->nullable()->after('brand');
                $table->index('program_id', 'mcp_program_id_index');
            });
        }
    }

    /** Needs of a program with their budget (2026_12_03_000004 adds the same table to databases made before it). */
    private function createKebutuhan(): void
    {
        if (Schema::hasTable('marketing_program_kebutuhan')) {
            return;
        }
        Schema::create('marketing_program_kebutuhan', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('program_id');
            $table->string('kategori', 30);                     // ads, cetak, produksi, merchandise, event, fee, lainnya
            $table->string('nama', 150);
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('satuan', 20)->nullable();
            $table->decimal('harga', 15, 2)->default(0);        // harga satuan
            $table->decimal('subtotal', 15, 2)->default(0);     // qty × harga, set on save
            $table->decimal('realisasi', 15, 2)->nullable();    // biaya yang benar-benar keluar
            $table->string('catatan', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('marketing_programs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_program_kebutuhan');
        if (Schema::hasTable('marketing_content_plans') && Schema::hasColumn('marketing_content_plans', 'program_id')) {
            Schema::table('marketing_content_plans', function (Blueprint $table) {
                $table->dropIndex('mcp_program_id_index');
                $table->dropColumn('program_id');
            });
        }
        Schema::dropIfExists('marketing_program_links');
        Schema::dropIfExists('marketing_program_targets');
        Schema::dropIfExists('marketing_programs');
    }
};
