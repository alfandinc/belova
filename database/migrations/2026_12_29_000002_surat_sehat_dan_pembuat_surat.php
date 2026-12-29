<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surat pasien: Surat Sehat (new table), who made each surat (created_by) and the diagnosa a Surat Diagnosa was made
 * with, so editing the asesmen later does not change an issued surat (null = made before this column: asesmen's own).
 */
return new class extends Migration
{
    private const SURAT = ['erm_suratistirahat', 'erm_suratmondok', 'erm_suratdiagnosa'];

    public function up(): void
    {
        foreach (self::SURAT as $tabel) {
            if (!Schema::hasColumn($tabel, 'created_by')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                });
            }
        }
        if (!Schema::hasColumn('erm_suratdiagnosa', 'diagnosa')) {
            Schema::table('erm_suratdiagnosa', function (Blueprint $table) {
                $table->json('diagnosa')->nullable()->after('visitation_id');
            });
        }

        if (!Schema::hasTable('erm_suratsehat')) {
            Schema::create('erm_suratsehat', function (Blueprint $table) {
                $table->id();
                $table->string('visitation_id')->nullable();
                $table->string('pasien_id', 6)->nullable();
                $table->foreignId('dokter_id')->nullable()->constrained('erm_dokters')->nullOnDelete();
                $table->date('tanggal');
                $table->string('keperluan');
                $table->decimal('tb', 5, 1)->nullable();
                $table->decimal('bb', 5, 1)->nullable();
                $table->string('td', 10)->nullable();
                $table->unsignedSmallInteger('nadi')->nullable();
                $table->unsignedSmallInteger('rr')->nullable();
                $table->decimal('suhu', 4, 1)->nullable();
                $table->string('buta_warna', 20)->nullable(); // null = tidak diperiksa
                $table->boolean('sehat');
                $table->string('catatan', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->foreign('visitation_id')->references('id')->on('erm_visitations')->nullOnDelete();
                $table->foreign('pasien_id')->references('id')->on('erm_pasiens')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erm_suratsehat');
        if (Schema::hasColumn('erm_suratdiagnosa', 'diagnosa')) {
            Schema::table('erm_suratdiagnosa', fn (Blueprint $table) => $table->dropColumn('diagnosa'));
        }
        foreach (self::SURAT as $tabel) {
            if (Schema::hasColumn($tabel, 'created_by')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropConstrainedForeignId('created_by'));
            }
        }
    }
};
