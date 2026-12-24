<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shared promo codes: one code for many patients, up to a quota. Only adds two nullable columns:
 * kuota = the row is a shared code; induk_id = the row is one use of that shared code.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('marketing_promo_vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_promo_vouchers', 'kuota')) {
                $table->unsignedInteger('kuota')->nullable()->after('kode');
            }
            // last: its presence tells the application that both are there (PromoVoucher::ready)
            if (!Schema::hasColumn('marketing_promo_vouchers', 'induk_id')) {
                $table->unsignedBigInteger('induk_id')->nullable()->after('kuota')->index();
            }
        });
    }

    public function down(): void
    {
        foreach (['induk_id', 'kuota'] as $column) {
            if (Schema::hasColumn('marketing_promo_vouchers', $column)) {
                Schema::table('marketing_promo_vouchers', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
