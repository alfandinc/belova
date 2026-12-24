<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promo codes (e-voucher) and the promo recorded on billing / invoice lines. Only adds: every new column is
 * nullable or has a default, existing promos stay "otomatis".
 */
return new class extends Migration {
    private const PROMO = ['cara_pakai', 'potongan_tipe', 'potongan_nilai', 'min_belanja', 'voucher_image'];

    public function up(): void
    {
        Schema::table('marketing_promos', function (Blueprint $table) {
            $has = fn (string $c) => Schema::hasColumn('marketing_promos', $c);
            if (!$has('cara_pakai')) {
                $table->string('cara_pakai', 20)->default('otomatis')->after('end_date');
            }
            if (!$has('potongan_tipe')) {
                $table->string('potongan_tipe', 20)->nullable();
            }
            if (!$has('potongan_nilai')) {
                $table->decimal('potongan_nilai', 12, 2)->nullable();
            }
            if (!$has('min_belanja')) {
                $table->decimal('min_belanja', 12, 2)->nullable();
            }
            if (!$has('voucher_image')) {
                $table->string('voucher_image')->nullable();
            }
        });

        foreach (['finance_billing', 'finance_invoice_items'] as $name) {
            if (!Schema::hasColumn($name, 'promo_id')) {
                Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger('promo_id')->nullable()->index());
            }
        }

        // last: its presence tells the application that everything above is there (PromoVoucher::ready)
        if (!Schema::hasTable('marketing_promo_vouchers')) {
            Schema::create('marketing_promo_vouchers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promo_id')->index();
                $table->string('kode', 40)->unique();
                $table->string('visitation_id')->nullable()->index();
                $table->unsignedBigInteger('invoice_id')->nullable()->index();
                $table->unsignedBigInteger('diklaim_oleh')->nullable();
                $table->timestamp('diklaim_at')->nullable();
                $table->timestamp('dipakai_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_promo_vouchers');
        foreach (['finance_billing', 'finance_invoice_items'] as $name) {
            if (Schema::hasColumn($name, 'promo_id')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn('promo_id'));
            }
        }
        $drop = array_values(array_filter(self::PROMO, fn ($c) => Schema::hasColumn('marketing_promos', $c)));
        if ($drop) {
            Schema::table('marketing_promos', fn (Blueprint $table) => $table->dropColumn($drop));
        }
    }
};
