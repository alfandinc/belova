<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hari Penting: kategori, brand (null = semua klinik), berulang tiap tahun,
 * pengingat H-x and who added / last changed it. all_day is left in place (no longer used).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('marketing_hari_pentings', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_hari_pentings', 'kategori')) {
                $table->string('kategori', 30)->nullable()->after('title');
            }
            if (!Schema::hasColumn('marketing_hari_pentings', 'brand')) {
                $table->string('brand', 100)->nullable()->after('kategori');
            }
            if (!Schema::hasColumn('marketing_hari_pentings', 'berulang_tahunan')) {
                $table->boolean('berulang_tahunan')->default(false)->after('end_date');
            }
            if (!Schema::hasColumn('marketing_hari_pentings', 'ingatkan_hari')) {
                $table->unsignedSmallInteger('ingatkan_hari')->default(7)->after('berulang_tahunan');
            }
            if (!Schema::hasColumn('marketing_hari_pentings', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('description');
            }
            if (!Schema::hasColumn('marketing_hari_pentings', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('marketing_hari_pentings', function (Blueprint $table) {
            foreach (['kategori', 'brand', 'berulang_tahunan', 'ingatkan_hari', 'created_by', 'updated_by'] as $col) {
                if (Schema::hasColumn('marketing_hari_pentings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
