<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target set by the dokter per measurement; empty = the sheet's rule (BB ideal, first visit + 5 months - 1 day)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('erm_slimming', function (Blueprint $table) {
            if (!Schema::hasColumn('erm_slimming', 'target_bb')) {
                $table->decimal('target_bb', 10, 2)->nullable()->after('skeletal_legs');
            }
            if (!Schema::hasColumn('erm_slimming', 'target_tanggal')) {
                $table->date('target_tanggal')->nullable()->after('target_bb');
            }
        });
    }

    public function down(): void
    {
        Schema::table('erm_slimming', function (Blueprint $table) {
            foreach (['target_tanggal', 'target_bb'] as $column) {
                if (Schema::hasColumn('erm_slimming', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
