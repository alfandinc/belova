<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Books, stage 2 (sales & cash): automatic journals from invoices, daily till count, issues to check.
 * Only akuntansi_* tables; no clinic or billing table is touched.
 */
return new class extends Migration
{
    /** New accounts of the standard chart: code => [name, parent code] */
    private const AKUN = [
        '1206' => ['EDC & QRIS Belum Cair', '1200'],
        '2210' => ['Pendapatan Paket Diterima di Muka', '2200'],
        '6115' => ['Selisih Kas', '6100'],
    ];

    /** Default mapping: [key, reference, code] */
    private const PEMETAAN = [
        ['metode_bayar', 'edc_bca', '1206'], ['metode_bayar', 'edc_bni', '1206'], ['metode_bayar', 'edc_bri', '1206'], ['metode_bayar', 'edc_mandiri', '1206'],
        ['metode_bayar', 'qris', '1206'], ['metode_bayar', 'shopee', '1203'], ['metode_bayar', 'tiktokshop', '1203'], ['metode_bayar', 'tokopedia', '1203'],
        ['paket_dimuka', '', '2210'], ['selisih_kas', '', '6115'], ['potongan_edc', '', '6112'], ['piutang_antar', '', '1205'], ['hutang_antar', '', '2208'],
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('akuntansi_jurnal', 'sumber_aktif')) {
            Schema::table('akuntansi_jurnal', function (Blueprint $table) {
                $table->string('sumber_aktif', 100)->nullable()->unique()->after('sumber_id'); // key of the source event; null once reversed, so one event has one journal in force
                $table->char('sidik', 40)->nullable()->after('sumber_aktif');                  // hash of the source amounts: differs = the transaction changed
                $table->string('lampiran', 255)->nullable()->after('referensi');               // proof photo / pdf (private storage)
            });
        }

        if (!Schema::hasTable('akuntansi_rincian_awal')) {
            Schema::create('akuntansi_rincian_awal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->constrained('akuntansi_badan_usaha')->cascadeOnDelete();
                $table->string('jenis', 10);                  // piutang (invoice) | paket (multi visit usage)
                $table->unsignedBigInteger('sumber_id');
                $table->foreignId('akun_id')->constrained('akuntansi_akun')->restrictOnDelete();
                $table->decimal('nilai', 18, 2);
                $table->timestamps();
                $table->unique(['jenis', 'sumber_id'], 'akuntansi_rincian_awal_unik');
            });
        }

        if (!Schema::hasTable('akuntansi_tutup_kasir')) {
            Schema::create('akuntansi_tutup_kasir', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kas_bank_id')->constrained('akuntansi_kas_bank')->restrictOnDelete();
                $table->date('tanggal');                      // business day (clinic cut off)
                $table->json('pecahan')->nullable();          // denomination => count
                $table->decimal('uang_fisik', 18, 2);
                $table->decimal('saldo_buku', 18, 2);
                $table->string('catatan', 500)->nullable();
                $table->string('status', 10);                 // cocok | menunggu | disetujui
                $table->unsignedBigInteger('dihitung_oleh')->nullable();
                $table->dateTime('dihitung_at')->nullable();
                $table->unsignedBigInteger('disetujui_oleh')->nullable();
                $table->dateTime('disetujui_at')->nullable();
                $table->foreignId('jurnal_id')->nullable()->constrained('akuntansi_jurnal')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['kas_bank_id', 'tanggal'], 'akuntansi_tutup_kasir_unik');
            });
        }

        if (!Schema::hasTable('akuntansi_proses')) {
            Schema::create('akuntansi_proses', function (Blueprint $table) {
                $table->id();
                $table->dateTime('mulai');
                $table->dateTime('selesai')->nullable();
                $table->unsignedInteger('diperiksa')->default(0);
                $table->unsignedInteger('dibuat')->default(0);
                $table->unsignedInteger('dibalik')->default(0);
                $table->unsignedInteger('gagal')->default(0);
                $table->string('galat', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable(); // null = the nightly run
            });
        }

        // last: its presence tells the application that stage 2 is there (Cek::siap)
        if (!Schema::hasTable('akuntansi_cek')) {
            Schema::create('akuntansi_cek', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badan_usaha_id')->nullable()->constrained('akuntansi_badan_usaha')->cascadeOnDelete();
                $table->string('kode', 30);                   // Cek::JENIS
                $table->boolean('menahan')->default(false);   // no journal until it is solved
                $table->string('sumber_type', 20);
                $table->unsignedBigInteger('sumber_id');
                $table->date('tanggal')->nullable();
                $table->string('pesan', 500);
                $table->dateTime('selesai_at')->nullable();
                $table->unsignedBigInteger('diterima_oleh')->nullable();
                $table->dateTime('diterima_at')->nullable();
                $table->string('alasan', 500)->nullable();
                $table->timestamps();
                $table->unique(['kode', 'sumber_type', 'sumber_id'], 'akuntansi_cek_unik');
                $table->index(['selesai_at', 'diterima_at']);
            });
        }

        $this->lengkapiAkun();
    }

    public function down(): void
    {
        foreach (['akuntansi_cek', 'akuntansi_proses', 'akuntansi_tutup_kasir', 'akuntansi_rincian_awal'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::table('akuntansi_pemetaan')->where('badan_usaha_id', 0)->where('unit_id', 0)->where(function ($q) {
            foreach (self::PEMETAAN as [$kunci, $rujukan]) {
                $q->orWhere(fn ($w) => $w->where('kunci', $kunci)->where('rujukan', $rujukan));
            }
        })->delete();
        foreach (array_keys(self::AKUN) as $kode) {
            $id = DB::table('akuntansi_akun')->where('kode', $kode)->value('id');
            if ($id && !DB::table('akuntansi_jurnal_baris')->where('akun_id', $id)->exists() && !DB::table('akuntansi_pemetaan')->where('akun_id', $id)->exists()) {
                DB::table('akuntansi_akun')->where('id', $id)->delete();
            }
        }
        if (Schema::hasColumn('akuntansi_jurnal', 'sumber_aktif')) {
            Schema::table('akuntansi_jurnal', function (Blueprint $table) {
                $table->dropUnique(['sumber_aktif']);
                $table->dropColumn(['sumber_aktif', 'sidik', 'lampiran']);
            });
        }
    }

    /** A standard chart installed by stage 1 gets the new accounts; an empty chart gets them when it is installed. */
    private function lengkapiAkun(): void
    {
        foreach (self::AKUN as $kode => [$nama, $kodeInduk]) {
            $induk = DB::table('akuntansi_akun')->where('kode', $kodeInduk)->where('is_induk', true)->first();
            if ($induk && !DB::table('akuntansi_akun')->where('kode', $kode)->exists()) {
                DB::table('akuntansi_akun')->insert([
                    'parent_id' => $induk->id, 'kode' => $kode, 'nama' => $nama, 'kategori' => $induk->kategori, 'saldo_normal' => $induk->saldo_normal,
                    'is_induk' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach (self::PEMETAAN as [$kunci, $rujukan, $kode]) {
            $akun = DB::table('akuntansi_akun')->where('kode', $kode)->where('is_induk', false)->value('id');
            if ($akun) {
                DB::table('akuntansi_pemetaan')->insertOrIgnore([
                    'kunci' => $kunci, 'rujukan' => $rujukan, 'badan_usaha_id' => 0, 'unit_id' => 0, 'akun_id' => $akun, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }
};
