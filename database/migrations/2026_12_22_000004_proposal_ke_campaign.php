<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Kerja: the proposal file moves from the program to the campaign (a program is a yearly frame; each
 * campaign is what gets pitched). Adds proposal_path / proposal_nama to marketing_campaigns and drops them from
 * marketing_programs. Guarded with hasTable / hasColumn because production schema can differ.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('marketing_campaigns') && !Schema::hasColumn('marketing_campaigns', 'proposal_path')) {
            Schema::table('marketing_campaigns', function (Blueprint $table) {
                $table->string('proposal_path', 255)->nullable()->after('pic_id');  // private file (local disk)
                $table->string('proposal_nama', 255)->nullable()->after('proposal_path'); // original file name
            });
        }
        if (Schema::hasTable('marketing_programs')) {
            foreach (['proposal_path', 'proposal_nama'] as $col) {
                if (Schema::hasColumn('marketing_programs', $col)) {
                    Schema::table('marketing_programs', fn (Blueprint $table) => $table->dropColumn($col));
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('marketing_programs') && !Schema::hasColumn('marketing_programs', 'proposal_path')) {
            Schema::table('marketing_programs', function (Blueprint $table) {
                $table->string('proposal_path', 255)->nullable()->after('pic_id');
                $table->string('proposal_nama', 255)->nullable()->after('proposal_path');
            });
        }
        if (Schema::hasTable('marketing_campaigns')) {
            foreach (['proposal_path', 'proposal_nama'] as $col) {
                if (Schema::hasColumn('marketing_campaigns', $col)) {
                    Schema::table('marketing_campaigns', fn (Blueprint $table) => $table->dropColumn($col));
                }
            }
        }
    }
};
