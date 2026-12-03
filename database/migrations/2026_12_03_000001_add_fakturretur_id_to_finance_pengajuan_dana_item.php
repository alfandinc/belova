<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran Inkaso: an approved retur ke supplier can cut the pengajuan as a minus row.
 * The column links that row to its retur so one retur is used only once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('finance_pengajuan_dana_item', 'fakturretur_id')) {
            Schema::table('finance_pengajuan_dana_item', function (Blueprint $table) {
                $table->unsignedBigInteger('fakturretur_id')->nullable()->after('fakturbeli_id');
                $table->index('fakturretur_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('finance_pengajuan_dana_item', 'fakturretur_id')) {
            Schema::table('finance_pengajuan_dana_item', function (Blueprint $table) {
                $table->dropIndex(['fakturretur_id']);
                $table->dropColumn('fakturretur_id');
            });
        }
    }
};
