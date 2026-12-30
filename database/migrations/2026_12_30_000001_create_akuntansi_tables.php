<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Accounting books per company (Tahap 1). Only new tables; finance_akun / finance_jurnal stay as they are. */
return new class extends Migration {
    private const TABLES = [
        'akuntansi_badan_usaha', 'akuntansi_unit', 'akuntansi_akun', 'akuntansi_kas_bank', 'akuntansi_pemetaan',
        'akuntansi_periode', 'akuntansi_jurnal', 'akuntansi_jurnal_baris', 'akuntansi_riwayat',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('akuntansi_badan_usaha')) {
            Schema::create('akuntansi_badan_usaha', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('kode', 6)->unique();          // part of the journal number
                $table->string('npwp', 30)->nullable();
                $table->boolean('is_pkp')->default(false);
                $table->date('tanggal_mulai');                // first day of the books, no journal before it
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('akuntansi_unit')) {
            Schema::create('akuntansi_unit', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->constrained('akuntansi_badan_usaha')->restrictOnDelete();
                $table->string('nama', 150);
                $table->string('jenis', 10);                  // klinik | kos | umum
                $table->unsignedBigInteger('klinik_id')->nullable()->unique(); // erm_klinik.id
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('akuntansi_akun')) {
            Schema::create('akuntansi_akun', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('akuntansi_akun')->restrictOnDelete();
                $table->string('kode', 20)->unique();
                $table->string('nama', 150);
                $table->string('kategori', 30);               // KategoriAkun
                $table->char('saldo_normal', 1);              // D | K
                $table->boolean('is_induk')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index('kategori');
            });
        }

        if (!Schema::hasTable('akuntansi_kas_bank')) {
            Schema::create('akuntansi_kas_bank', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->constrained('akuntansi_badan_usaha')->restrictOnDelete();
                $table->foreignId('akun_id')->unique()->constrained('akuntansi_akun')->restrictOnDelete();
                $table->string('jenis', 10);                  // kas | bank | ewallet
                $table->string('nama', 150);
                $table->string('nama_bank', 100)->nullable();
                $table->string('no_rekening', 50)->nullable();
                $table->string('atas_nama', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('akuntansi_pemetaan')) {
            Schema::create('akuntansi_pemetaan', function (Blueprint $table) {
                $table->id();
                $table->string('kunci', 50);                  // KunciPemetaan
                $table->string('rujukan', 50)->default('');   // e.g. the payment method
                $table->unsignedBigInteger('badan_usaha_id')->default(0); // 0 = every company
                $table->unsignedBigInteger('unit_id')->default(0);        // 0 = every unit
                $table->foreignId('akun_id')->constrained('akuntansi_akun')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['kunci', 'rujukan', 'badan_usaha_id', 'unit_id'], 'akuntansi_pemetaan_unik');
            });
        }

        if (!Schema::hasTable('akuntansi_periode')) {
            Schema::create('akuntansi_periode', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->constrained('akuntansi_badan_usaha')->cascadeOnDelete();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->dateTime('ditutup_at')->nullable();   // null = open
                $table->unsignedBigInteger('ditutup_oleh')->nullable();
                $table->timestamps();
                $table->unique(['badan_usaha_id', 'tahun', 'bulan'], 'akuntansi_periode_unik');
            });
        }

        if (!Schema::hasTable('akuntansi_jurnal')) {
            Schema::create('akuntansi_jurnal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->constrained('akuntansi_badan_usaha')->restrictOnDelete();
                $table->string('nomor', 40)->nullable()->unique(); // given on approval
                $table->unsignedInteger('urut')->nullable();
                $table->date('tanggal');
                $table->string('jenis', 15);
                $table->string('status', 10);
                $table->string('keterangan', 500);
                $table->string('referensi', 100)->nullable();
                $table->decimal('total', 18, 2)->default(0);  // sum of the debits
                $table->string('sumber_type', 50)->nullable(); // source document of an automatic journal (Tahap 2)
                $table->unsignedBigInteger('sumber_id')->nullable();
                $table->foreignId('pembalik_dari_id')->nullable()->unique()->constrained('akuntansi_jurnal')->restrictOnDelete();
                $table->unsignedBigInteger('dibuat_oleh')->nullable();
                $table->unsignedBigInteger('diputuskan_oleh')->nullable(); // approved or rejected by
                $table->dateTime('diputuskan_at')->nullable();
                $table->string('alasan_tolak', 500)->nullable();
                $table->timestamps();
                $table->index(['badan_usaha_id', 'tanggal']);
                $table->index(['status', 'tanggal']);
                $table->index(['sumber_type', 'sumber_id']);
            });
        }

        if (!Schema::hasTable('akuntansi_jurnal_baris')) {
            Schema::create('akuntansi_jurnal_baris', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jurnal_id')->constrained('akuntansi_jurnal')->cascadeOnDelete();
                $table->unsignedSmallInteger('urutan');
                $table->foreignId('akun_id')->constrained('akuntansi_akun')->restrictOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('akuntansi_unit')->restrictOnDelete();
                $table->decimal('debit', 18, 2)->default(0);
                $table->decimal('kredit', 18, 2)->default(0);
                $table->string('keterangan', 255)->nullable();
                $table->index(['akun_id', 'jurnal_id']);
            });
        }

        // last: its presence tells the application that all tables are there (BadanUsaha::siap)
        if (!Schema::hasTable('akuntansi_riwayat')) {
            Schema::create('akuntansi_riwayat', function (Blueprint $table) {
                $table->id();
                $table->string('objek_type', 30);
                $table->unsignedBigInteger('objek_id');
                $table->string('aksi', 30);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('catatan', 500)->nullable();
                $table->json('data')->nullable();             // {sebelum, sesudah}
                $table->timestamp('created_at')->nullable();
                $table->index(['objek_type', 'objek_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
