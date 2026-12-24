<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Program Kerja (2026-12-22): a program (1 klinik, 1+ tujuan) holds campaigns; a campaign holds
 * event / promo / konten. Targets and budget lines may belong to the program, a campaign or one item
 * of a campaign. One item belongs to at most one campaign (unique link).
 * Safe on a database that has not run 2026_12_03_000003 yet (then it does nothing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('marketing_programs')) {
            return;
        }

        if (!Schema::hasTable('marketing_campaigns')) {
            Schema::create('marketing_campaigns', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('program_id');
                $table->string('nama', 150);
                $table->text('deskripsi')->nullable();
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->unsignedBigInteger('pic_id')->nullable();
                $table->string('status', 20)->default('draft');      // same values as marketing_programs.status
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->text('evaluasi')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('program_id')->references('id')->on('marketing_programs')->cascadeOnDelete();
                $table->index('status');
                $table->index(['tanggal_mulai', 'tanggal_selesai']);
            });
        }

        // tujuan: one value → JSON list (["akuisisi","retensi"])
        $col = DB::selectOne("SELECT DATA_TYPE t, CHARACTER_MAXIMUM_LENGTH l FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'marketing_programs' AND COLUMN_NAME = 'tujuan'");
        if ($col && (int) $col->l < 255) {
            Schema::table('marketing_programs', fn (Blueprint $table) => $table->string('tujuan', 255)->change());
        }
        DB::table('marketing_programs')->where('tujuan', 'not like', '[%')
            ->update(['tujuan' => DB::raw('JSON_ARRAY(tujuan)')]);

        foreach (['marketing_program_targets', 'marketing_program_kebutuhan'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (!Schema::hasColumn($t, 'campaign_id')) {
                    $table->unsignedBigInteger('campaign_id')->nullable()->after('program_id');
                    $table->foreign('campaign_id')->references('id')->on('marketing_campaigns')->cascadeOnDelete();
                }
                if (!Schema::hasColumn($t, 'linkable_type')) {
                    $table->string('linkable_type', 20)->nullable()->after('campaign_id');   // event / promo / konten
                    $table->unsignedBigInteger('linkable_id')->nullable()->after('linkable_type');
                }
                if ($t === 'marketing_program_targets' && !Schema::hasColumn($t, 'tujuan')) {
                    $table->string('tujuan', 30)->nullable()->after('label');
                }
            });
        }

        if (!Schema::hasColumn('marketing_program_links', 'campaign_id')) {
            Schema::table('marketing_program_links', function (Blueprint $table) {
                $table->unsignedBigInteger('campaign_id')->nullable()->after('program_id');
                $table->foreign('campaign_id')->references('id')->on('marketing_campaigns')->cascadeOnDelete();
                $table->index('program_id', 'mpl_program_index');   // FK index once the old unique is gone
            });
        }

        // old content-plan → program link becomes a 'konten' link
        if (Schema::hasColumn('marketing_content_plans', 'program_id')) {
            $rows = DB::table('marketing_content_plans')->whereNotNull('program_id')
                ->whereIn('program_id', DB::table('marketing_programs')->select('id'))
                ->get(['id', 'program_id']);
            foreach ($rows as $r) {
                DB::table('marketing_program_links')->insertOrIgnore([
                    'program_id' => $r->program_id, 'linkable_type' => 'konten', 'linkable_id' => $r->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // one item → one program/campaign: keep the oldest link of a duplicated item
        $indexes = collect(DB::select('SHOW INDEX FROM marketing_program_links'))->pluck('Key_name')->unique();
        if (!$indexes->contains('mpl_linkable_unique')) {
            DB::statement('DELETE l1 FROM marketing_program_links l1 JOIN marketing_program_links l2
                ON l1.linkable_type = l2.linkable_type AND l1.linkable_id = l2.linkable_id AND l1.id > l2.id');
            Schema::table('marketing_program_links', function (Blueprint $table) use ($indexes) {
                if ($indexes->contains('mpl_program_link_unique')) {
                    $table->dropUnique('mpl_program_link_unique');
                }
                if ($indexes->contains('mpl_linkable_index')) {
                    $table->dropIndex('mpl_linkable_index');
                }
                $table->unique(['linkable_type', 'linkable_id'], 'mpl_linkable_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_campaigns')) {
            return;
        }

        Schema::table('marketing_program_links', function (Blueprint $table) {
            $table->dropUnique('mpl_linkable_unique');
            $table->index(['linkable_type', 'linkable_id'], 'mpl_linkable_index');
            $table->unique(['program_id', 'linkable_type', 'linkable_id'], 'mpl_program_link_unique');
            $table->dropForeign(['campaign_id']);
            $table->dropColumn('campaign_id');
            $table->dropIndex('mpl_program_index');
        });
        DB::table('marketing_program_links')->where('linkable_type', 'konten')->delete();

        foreach (['marketing_program_targets', 'marketing_program_kebutuhan'] as $t) {
            DB::table($t)->whereNotNull('campaign_id')->delete();
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropForeign(['campaign_id']);
                $table->dropColumn(['campaign_id', 'linkable_type', 'linkable_id']);
                if ($t === 'marketing_program_targets') {
                    $table->dropColumn('tujuan');
                }
            });
        }

        DB::table('marketing_programs')->where('tujuan', 'like', '[%')
            ->update(['tujuan' => DB::raw("JSON_UNQUOTE(JSON_EXTRACT(tujuan, '$[0]'))")]);

        Schema::dropIfExists('marketing_campaigns');
    }
};
