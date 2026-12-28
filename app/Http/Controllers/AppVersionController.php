<?php

namespace App\Http\Controllers;

use App\Models\AppVersion;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AppVersionController extends Controller
{
    private static bool $schemaChecked = false;

    /**
     * Auto-ensures `ios_version` and `android_version` columns exist on `app_versions`
     * and backfills existing rows seamlessly without requiring manual shell access on cPanel.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }

        try {
            if (Schema::hasTable('app_versions')) {
                $needsIosVer = !Schema::hasColumn('app_versions', 'ios_version');
                $needsAndroidVer = !Schema::hasColumn('app_versions', 'android_version');
                $needsAppType = !Schema::hasColumn('app_versions', 'app_type');
                $needsUpdateReq = !Schema::hasColumn('app_versions', 'update_required');

                if ($needsIosVer || $needsAndroidVer || $needsAppType || $needsUpdateReq) {
                    Schema::table('app_versions', function (Blueprint $table) use (
                        $needsIosVer,
                        $needsAndroidVer,
                        $needsAppType,
                        $needsUpdateReq
                    ) {
                        if ($needsIosVer) {
                            $table->string('ios_version', 64)->nullable()->after('version');
                        }
                        if ($needsAndroidVer) {
                            $table->string('android_version', 64)->nullable()->after('version');
                        }
                        if ($needsAppType) {
                            $table->string('app_type', 16)->nullable()->default('yes');
                        }
                        if ($needsUpdateReq) {
                            $table->string('update_required', 16)->nullable()->default('no');
                        }
                    });
                }

                // Backfill newly added platform columns from legacy `version` column if empty
                $rows = DB::table('app_versions')->get(['id', 'version', 'ios_version', 'android_version']);
                foreach ($rows as $row) {
                    $baseVer = trim((string) ($row->version ?? ''));
                    if ($baseVer === '') {
                        continue;
                    }
                    $updates = [];
                    if (trim((string) ($row->ios_version ?? '')) === '') {
                        $updates['ios_version'] = $baseVer;
                    }
                    if (trim((string) ($row->android_version ?? '')) === '') {
                        $updates['android_version'] = $baseVer;
                    }
                    if (!empty($updates)) {
                        DB::table('app_versions')->where('id', $row->id)->update($updates);
                    }
                }
            }

            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            Log::warning('AppVersionController::ensureSchema failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Detects caller OS (`ios` | `android` | `''`) from query, `X-Device-Platform` header, or `User-Agent`.
     */
    public static function detectRequestPlatform(Request $request): string
    {
        $raw = strtolower(trim((string) (
            $request->query('platform')
            ?: $request->header('X-Device-Platform', '')
        )));

        if ($raw === 'ios' || $raw === 'iphone' || $raw === 'ipad') {
            return 'ios';
        }
        if ($raw === 'android') {
            return 'android';
        }

        $ua = strtolower((string) $request->userAgent());
        if ($ua !== '') {
            if (str_contains($ua, 'android')) {
                return 'android';
            }
            if (
                str_contains($ua, 'iphone') ||
                str_contains($ua, 'ipad') ||
                str_contains($ua, 'ios') ||
                str_contains($ua, 'cfnetwork') ||
                str_contains($ua, 'darwin')
            ) {
                return 'ios';
            }
        }

        return '';
    }

    public function addVersions()
    {
        self::ensureSchema();

        $appVersion = AppVersion::firstOrCreate(
            ['id' => 1],
            [
                'version' => '2.0',
                'ios_version' => '2.0',
                'android_version' => '2.0.0',
                'ios' => 'https://apps.apple.com',
                'android' => 'https://play.google.com',
                'des' => '',
                'update_required' => 'no',
                'app_type' => 'yes',
            ]
        );

        if (trim((string) $appVersion->ios_version) === '') {
            $appVersion->ios_version = $appVersion->version ?: '2.0';
        }
        if (trim((string) $appVersion->android_version) === '') {
            $appVersion->android_version = $appVersion->version ?: '2.0.0';
        }

        return view('admin.app_version.app_version_add', compact('appVersion'));
    }

    public function updateVersions(Request $request)
    {
        self::ensureSchema();

        // Backward-compatible fallback if an old form posts `version` without `ios_version`
        if (!$request->filled('ios_version') && $request->filled('version')) {
            $request->merge(['ios_version' => $request->input('version')]);
        }
        if (!$request->filled('android_version') && $request->filled('version')) {
            $request->merge(['android_version' => $request->input('version')]);
        }

        $request->validate([
            'ios_version' => 'required|string|max:32',
            'android_version' => 'required|string|max:32',
            'ios' => 'required|url',
            'android' => 'required|url',
            'des' => 'nullable|string|max:500',
        ], [
            'ios_version.required' => 'يجب إدخال إصدار تطبيق الآيفون (iOS).',
            'android_version.required' => 'يجب إدخال إصدار تطبيق الأندرويد (Android).',
            'ios.required' => 'يجب إدخال رابط التطبيق على App Store.',
            'ios.url' => 'رابط App Store يجب أن يكون رابطًا صحيحًا.',
            'android.required' => 'يجب إدخال رابط التطبيق على Google Play.',
            'android.url' => 'رابط Google Play يجب أن يكون رابطًا صحيحًا.',
            'des.string' => 'يجب أن يكون الوصف نصًا.',
            'des.max' => 'يجب ألا يتجاوز الوصف 500 حرف.',
        ]);

        $iosVer = trim((string) $request->input('ios_version'));
        $androidVer = trim((string) $request->input('android_version'));

        $payload = [
            'version' => $iosVer,
            'ios' => trim((string) $request->input('ios')),
            'android' => trim((string) $request->input('android')),
            'des' => $request->input('des'),
            'app_type' => $request->input('app_type', 'yes'),
            'update_required' => $request->input('update_required', 'no'),
        ];

        if (Schema::hasColumn('app_versions', 'ios_version')) {
            $payload['ios_version'] = $iosVer;
        }
        if (Schema::hasColumn('app_versions', 'android_version')) {
            $payload['android_version'] = $androidVer;
        }

        AppVersion::updateOrCreate(['id' => 1], $payload);

        $notification = [
            'message' => 'تم تحديث إصدارات التطبيق (iOS و Android) بنجاح',
            'alert-type' => 'success',
        ];

        return back()->with($notification)->with('success', 'تم تحديث إصدارات التطبيق (iOS و Android) بنجاح');
    }

    /**
     * API: `GET /api/setting/app/{id}`
     * Automatically serves the platform-matched version string inside `version` so existing
     * iOS App Store builds (`2.0`) and Android Google Play builds (`2.0.0`) each receive
     * their exact store version independently without conflict.
     */
    public function getSettingApp(Request $request, $id)
    {
        self::ensureSchema();

        $record = AppVersion::where('id', $id)->first();
        if (!$record) {
            return response()->json(null);
        }

        $platform = self::detectRequestPlatform($request);
        $iosVer = trim((string) ($record->ios_version ?: $record->version));
        $androidVer = trim((string) ($record->android_version ?: $record->version));

        if ($platform === 'android') {
            $effectiveVersion = $androidVer !== '' ? $androidVer : $iosVer;
        } else {
            // iOS devices (`X-Device-Platform: ios`) & legacy default receive the iOS version
            $effectiveVersion = $iosVer !== '' ? $iosVer : $androidVer;
        }

        $data = $record->toArray();
        $data['version'] = $effectiveVersion;
        $data['ios_version'] = $iosVer;
        $data['android_version'] = $androidVer;

        return response()->json($data);
    }
}
