<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_device_sessions')) {
            Schema::create('user_device_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('session_token_hash', 128)->nullable()->index();
                $table->string('device_id', 120)->nullable()->index();
                $table->string('device_name', 190)->nullable();
                $table->string('device_platform', 32)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->unsignedSmallInteger('switches_24h')->default(0);
                $table->timestamp('switch_window_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->string('revoked_reason', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_device_sessions');
    }
};
