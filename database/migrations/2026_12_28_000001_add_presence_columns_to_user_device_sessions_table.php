<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_device_sessions')) {
            Schema::table('user_device_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('user_device_sessions', 'current_screen')) {
                    $table->string('current_screen', 160)->nullable()->after('device_platform');
                }
                if (!Schema::hasColumn('user_device_sessions', 'app_state')) {
                    $table->string('app_state', 24)->default('foreground')->after('current_screen');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_device_sessions')) {
            Schema::table('user_device_sessions', function (Blueprint $table) {
                $drop = [];
                if (Schema::hasColumn('user_device_sessions', 'current_screen')) {
                    $drop[] = 'current_screen';
                }
                if (Schema::hasColumn('user_device_sessions', 'app_state')) {
                    $drop[] = 'app_state';
                }
                if (!empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
