<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MikroTik WiFi page: who changed what on the router, and which hotspot user belongs to a kos room.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wifi_router_logs')) {
            Schema::create('wifi_router_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action', 40);
                $table->string('target', 120)->nullable()->index();
                $table->text('description')->nullable();
                $table->json('data')->nullable();
                $table->boolean('success')->default(true);
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('bcl_room_wifi') && ! Schema::hasColumn('bcl_room_wifi', 'hotspot_user')) {
            Schema::table('bcl_room_wifi', function (Blueprint $table) {
                $table->string('hotspot_user', 100)->nullable()->after('ssid');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bcl_room_wifi') && Schema::hasColumn('bcl_room_wifi', 'hotspot_user')) {
            Schema::table('bcl_room_wifi', function (Blueprint $table) {
                $table->dropColumn('hotspot_user');
            });
        }
        Schema::dropIfExists('wifi_router_logs');
    }
};
