<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_versions')) {
            return;
        }

        $addIosVersion = !Schema::hasColumn('app_versions', 'ios_version');
        $addAndroidVersion = !Schema::hasColumn('app_versions', 'android_version');
        $addAppType = !Schema::hasColumn('app_versions', 'app_type');
        $addUpdateRequired = !Schema::hasColumn('app_versions', 'update_required');

        if ($addIosVersion || $addAndroidVersion || $addAppType || $addUpdateRequired) {
            Schema::table('app_versions', function (Blueprint $table) use (
                $addIosVersion,
                $addAndroidVersion,
                $addAppType,
                $addUpdateRequired
            ) {
                if ($addIosVersion) {
                    $table->string('ios_version', 64)->nullable()->after('version');
                }
                if ($addAndroidVersion) {
                    $table->string('android_version', 64)->nullable()->after('version');
                }
                if ($addAppType) {
                    $table->string('app_type', 16)->nullable()->default('yes');
                }
                if ($addUpdateRequired) {
                    $table->string('update_required', 16)->nullable()->default('no');
                }
            });
        }

        // Backfill ios_version and android_version from existing version column
        DB::table('app_versions')
            ->whereNull('ios_version')
            ->orWhere('ios_version', '')
            ->update(['ios_version' => DB::raw('version')]);

        DB::table('app_versions')
            ->whereNull('android_version')
            ->orWhere('android_version', '')
            ->update(['android_version' => DB::raw('version')]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_versions')) {
            return;
        }

        Schema::table('app_versions', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('app_versions', 'ios_version')) {
                $dropCols[] = 'ios_version';
            }
            if (Schema::hasColumn('app_versions', 'android_version')) {
                $dropCols[] = 'android_version';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
