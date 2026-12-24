<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Kerja: optional budget ceiling (plafon). Budget lines are summed bottom-up (item → campaign →
 * program) and the screens warn when the total passes the ceiling. Safe when the table is missing.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('marketing_programs') && !Schema::hasColumn('marketing_programs', 'plafon_anggaran')) {
            Schema::table('marketing_programs', function (Blueprint $table) {
                $table->decimal('plafon_anggaran', 15, 2)->nullable()->after('tanggal_selesai');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('marketing_programs') && Schema::hasColumn('marketing_programs', 'plafon_anggaran')) {
            Schema::table('marketing_programs', fn (Blueprint $table) => $table->dropColumn('plafon_anggaran'));
        }
    }
};
