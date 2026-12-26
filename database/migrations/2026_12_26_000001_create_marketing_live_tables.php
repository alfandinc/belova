<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Live broadcasts (TikTok / Shopee / Instagram): one session, one result row per platform. Only new tables. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('marketing_live_sessions')) {
            Schema::create('marketing_live_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('brand', 100);                 // business unit, like marketing_programs.brand
                $table->string('topik', 200);
                $table->string('host', 100);
                $table->dateTime('mulai');
                $table->dateTime('selesai');                  // may be past midnight
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->index('mulai');
                $table->index(['brand', 'mulai']);
            });
        }

        // last: its presence tells the application that both are there (LiveSession::ready)
        if (!Schema::hasTable('marketing_live_results')) {
            Schema::create('marketing_live_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_session_id')->constrained('marketing_live_sessions')->cascadeOnDelete();
                $table->string('platform', 20);
                // as shown in the platform's own report; null = not shown there, which is not the same as 0
                $table->unsignedBigInteger('gmv')->nullable();
                $table->unsignedInteger('produk_terjual')->nullable();
                $table->unsignedInteger('penonton')->nullable();
                $table->unsignedInteger('impresi')->nullable();
                $table->unsignedInteger('tayangan')->nullable();
                $table->unsignedInteger('durasi_tonton')->nullable();   // seconds
                foreach (['persen_komentar', 'rasio_follower', 'rasio_ketuk_pratinjau', 'ctr', 'persen_pesanan', 'persen_dibagikan', 'rasio_like'] as $persen) {
                    $table->decimal($persen, 10, 2)->nullable();        // rasio like goes over 100%
                }
                $table->unsignedInteger('tayangan_1m')->nullable();
                $table->string('screenshot')->nullable();
                $table->timestamps();
                $table->unique(['live_session_id', 'platform']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_live_results');
        Schema::dropIfExists('marketing_live_sessions');
    }
};
