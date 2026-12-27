<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DeviceSessionService
{
    /** Seconds within which a foreground user is considered live "متصل الآن" */
    public const ONLINE_WINDOW_SECONDS = 75;

    /** Seconds within which a backgrounded/briefly paused user is considered "نشط قبل قليل" */
    public const IDLE_WINDOW_SECONDS = 300;

    private static bool $schemaChecked = false;

    /**
     * Auto-ensure `user_device_sessions` table and presence columns exist so deployments
     * work seamlessly even before manual migrations are run.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }

        try {
            if (!Schema::hasTable('user_device_sessions')) {
                Schema::create('user_device_sessions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->unique();
                    $table->string('session_token_hash', 128)->nullable()->index();
                    $table->string('device_id', 120)->nullable()->index();
                    $table->string('device_name', 190)->nullable();
                    $table->string('device_platform', 32)->nullable();
                    $table->string('current_screen', 160)->nullable();
                    $table->string('app_state', 24)->default('foreground');
                    $table->string('ip_address', 64)->nullable();
                    $table->unsignedSmallInteger('switches_24h')->default(0);
                    $table->timestamp('switch_window_at')->nullable();
                    $table->timestamp('last_login_at')->nullable();
                    $table->timestamp('last_seen_at')->nullable();
                    $table->timestamp('revoked_at')->nullable();
                    $table->string('revoked_reason', 64)->nullable();
                    $table->timestamps();
                });
            } else {
                $needsScreen = !Schema::hasColumn('user_device_sessions', 'current_screen');
                $needsState = !Schema::hasColumn('user_device_sessions', 'app_state');
                if ($needsScreen || $needsState) {
                    Schema::table('user_device_sessions', function (Blueprint $table) use ($needsScreen, $needsState) {
                        if ($needsScreen) {
                            $table->string('current_screen', 160)->nullable()->after('device_platform');
                        }
                        if ($needsState) {
                            $table->string('app_state', 24)->default('foreground')->after('device_platform');
                        }
                    });
                }
            }
            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            Log::warning('DeviceSessionService::ensureSchema failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Decode optional `b64:...` UTF-8 header/input values safely.
     */
    private static function decodePossiblyBase64Value(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed !== '' && str_starts_with($trimmed, 'b64:')) {
            $decoded = base64_decode(substr($trimmed, 4), true);
            if (is_string($decoded) && trim($decoded) !== '') {
                return trim($decoded);
            }
            return '';
        }
        return $trimmed;
    }

    /**
     * Extract device & current-screen metadata from request body or headers.
     *
     * @return array{device_id: string, device_name: string, device_platform: string, current_screen: string, app_state: string, ip: ?string}
     */
    public static function extractDeviceMeta(?Request $request = null): array
    {
        $req = $request ?? request();

        $deviceId = trim((string) ($req->input('device_id') ?: $req->header('X-Device-Id', '')));
        $rawDeviceName = self::decodePossiblyBase64Value(
            (string) ($req->input('device_name') ?: $req->header('X-Device-Name', ''))
        );
        $rawPlatform = strtolower(trim((string) ($req->input('device_platform') ?: $req->header('X-Device-Platform', ''))));

        $deviceName = $rawDeviceName;
        $platform = $rawPlatform;

        $currentScreen = self::decodePossiblyBase64Value(
            (string) ($req->input('current_screen') ?: $req->header('X-Current-Screen', ''))
        );
        // Strip control characters if any
        $currentScreen = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $currentScreen) ?? '');

        $rawState = strtolower(trim((string) ($req->input('app_state') ?: $req->header('X-App-State', ''))));
        $appState = '';
        if (in_array($rawState, ['background', 'paused', 'inactive', 'hidden', 'detached'], true)) {
            $appState = 'background';
        } elseif ($rawState === 'foreground' || $rawState === 'resumed') {
            $appState = 'foreground';
        }

        if ($platform === '') {
            $ua = strtolower((string) $req->userAgent());
            if (str_contains($ua, 'iphone') || str_contains($ua, 'ipad') || str_contains($ua, 'ios') || str_contains($ua, 'darwin')) {
                $platform = 'ios';
            } elseif (str_contains($ua, 'android')) {
                $platform = 'android';
            } else {
                $platform = 'mobile';
            }
        }

        if ($deviceName === '') {
            $deviceName = match ($platform) {
                'ios' => 'جهاز iPhone / iPad',
                'android' => 'هاتف Android',
                default => 'جهاز جوال',
            };
        }

        return [
            'device_id' => substr($deviceId, 0, 120),
            'device_name' => mb_substr($deviceName, 0, 185, 'UTF-8'),
            'device_platform' => substr($platform, 0, 32),
            'has_explicit_device_name' => ($rawDeviceName !== ''),
            'has_explicit_platform' => ($rawPlatform !== ''),
            'current_screen' => mb_substr($currentScreen, 0, 150, 'UTF-8'),
            'app_state' => $appState,
            'ip' => $req->ip() ? substr((string) $req->ip(), 0, 64) : null,
        ];
    }

    /**
     * Issues a new exclusive mobile session token for `$user`, invalidating any previous device's
     * session immediately and sending a real-time FCM force-logout push to the displaced device.
     */
    public static function issueExclusiveSession(User $user, ?Request $request = null): string
    {
        self::ensureSchema();

        $meta = self::extractDeviceMeta($request);
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $now = Carbon::now();

        $existing = DB::table('user_device_sessions')
            ->where('user_id', $user->id)
            ->first();

        $prevDeviceId = trim((string) ($existing->device_id ?? ''));
        $prevTokenHash = trim((string) ($existing->session_token_hash ?? ''));
        $wasActiveSession = ($existing !== null && $prevTokenHash !== '' && empty($existing->revoked_at));

        $isDifferentDevice = $wasActiveSession && (
            $prevDeviceId === '' ||
            $meta['device_id'] === '' ||
            !hash_equals($prevDeviceId, $meta['device_id'])
        );

        // Compute rolling 24h device-switch count
        $switches24h = 0;
        $windowStart = $now;

        if ($existing && !empty($existing->switch_window_at)) {
            $prevWindow = Carbon::parse($existing->switch_window_at);
            if ($prevWindow->diffInHours($now) < 24) {
                $switches24h = (int) ($existing->switches_24h ?? 0);
                $windowStart = $prevWindow;
            }
        }

        if ($isDifferentDevice) {
            $switches24h++;
        }

        $initialScreen = $meta['current_screen'] !== '' ? $meta['current_screen'] : 'الرئيسية';

        // Persist new exclusive session immediately
        if ($existing) {
            DB::table('user_device_sessions')
                ->where('user_id', $user->id)
                ->update([
                    'session_token_hash' => $tokenHash,
                    'device_id' => $meta['device_id'] !== '' ? $meta['device_id'] : ($prevDeviceId ?: null),
                    'device_name' => $meta['device_name'],
                    'device_platform' => $meta['device_platform'],
                    'current_screen' => $initialScreen,
                    'app_state' => 'foreground',
                    'ip_address' => $meta['ip'],
                    'switches_24h' => $switches24h,
                    'switch_window_at' => $windowStart,
                    'last_login_at' => $now,
                    'last_seen_at' => $now,
                    'revoked_at' => null,
                    'revoked_reason' => null,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('user_device_sessions')->insert([
                'user_id' => $user->id,
                'session_token_hash' => $tokenHash,
                'device_id' => $meta['device_id'] !== '' ? $meta['device_id'] : null,
                'device_name' => $meta['device_name'],
                'device_platform' => $meta['device_platform'],
                'current_screen' => $initialScreen,
                'app_state' => 'foreground',
                'ip_address' => $meta['ip'],
                'switches_24h' => 0,
                'switch_window_at' => $now,
                'last_login_at' => $now,
                'last_seen_at' => $now,
                'revoked_at' => null,
                'revoked_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // If another device was previously active, clear its FCM token on User and send instant force-logout push
        if ($isDifferentDevice) {
            $oldFcmToken = trim((string) ($user->token ?? ''));
            if ($oldFcmToken !== '' && !in_array(strtolower($oldFcmToken), ['non', 'null'], true)) {
                try {
                    $user->token = '';
                    $user->save();
                } catch (\Throwable $e) {
                }

                try {
                    (new FirebaseNotificationService())->sendForceLogoutPush(
                        $oldFcmToken,
                        (int) $user->id,
                        'تم تسجيل الدخول إلى حسابك من جهاز آخر (' . $meta['device_name'] . ')، وتم إنهاء الجلسة على هذا الجهاز لحماية حسابك.',
                        'session_replaced'
                    );
                } catch (\Throwable $e) {
                }
            }
        }

        return $plainToken;
    }

    /**
     * Validates an incoming session token for a user and updates live presence metadata efficiently.
     * Supports seamless first-time binding for users upgrading from an older app build
     * ONLY if no other device has already claimed an active session for that user.
     *
     * @return array{valid: bool, code_key: string, message: string, issued_token?: ?string}
     */
    public static function validateOrBootstrapSession(int $userId, ?string $plainToken, ?Request $request = null, bool $allowLegacyBootstrap = false): array
    {
        self::ensureSchema();

        if ($userId <= 0) {
            return [
                'valid' => false,
                'code_key' => 'invalid_user',
                'message' => 'بيانات الجلسة غير صالحة.',
            ];
        }

        $cleanToken = trim((string) $plainToken);
        $existing = DB::table('user_device_sessions')
            ->where('user_id', $userId)
            ->first();

        // Case 1: User has never had a row in `user_device_sessions` yet (upgraded from previous app version)
        if (!$existing) {
            if ($allowLegacyBootstrap) {
                $user = User::find($userId);
                if (!$user) {
                    return [
                        'valid' => false,
                        'code_key' => 'user_not_found',
                        'message' => 'الحساب غير موجود.',
                    ];
                }
                $newToken = self::issueExclusiveSession($user, $request);
                return [
                    'valid' => true,
                    'code_key' => 'session_bootstrapped',
                    'message' => 'تم تفعيل حماية الجلسة.',
                    'issued_token' => $newToken,
                ];
            }

            return [
                'valid' => true,
                'code_key' => 'legacy_untracked',
                'message' => 'OK',
            ];
        }

        // Case 2: Admin explicitly revoked this user's mobile session
        if (!empty($existing->revoked_at) || empty($existing->session_token_hash)) {
            $reason = (string) ($existing->revoked_reason ?? 'session_revoked');
            return [
                'valid' => false,
                'code_key' => $reason === 'user_logout' ? 'session_logged_out' : 'session_revoked',
                'message' => 'انتهت صلاحية الجلسة الحالية، يرجى تسجيل الدخول مجدداً.',
            ];
        }

        // Case 3: Active session exists on server, so incoming token MUST match!
        if ($cleanToken === '') {
            return [
                'valid' => false,
                'code_key' => 'session_replaced',
                'message' => 'تم تسجيل الدخول إلى حسابك من جهاز آخر، تم إنهاء الجلسة الحالية لحماية حسابك.',
            ];
        }

        $incomingHash = hash('sha256', $cleanToken);
        if (!hash_equals((string) $existing->session_token_hash, $incomingHash)) {
            return [
                'valid' => false,
                'code_key' => 'session_replaced',
                'message' => 'تم تسجيل الدخول إلى حسابك من جهاز آخر، تم إنهاء الجلسة الحالية لحماية حسابك.',
            ];
        }

        // Valid active session -> update presence if screen/state changed or >= 20s elapsed since last heartbeat
        try {
            $now = Carbon::now();
            $meta = self::extractDeviceMeta($request);
            $lastSeen = !empty($existing->last_seen_at) ? Carbon::parse($existing->last_seen_at) : null;
            $ageSec = $lastSeen ? max(0, $now->getTimestamp() - $lastSeen->getTimestamp()) : 9999;

            $incomingScreen = $meta['current_screen'];
            $incomingState = $meta['app_state'] !== '' ? $meta['app_state'] : 'foreground';
            $screenChanged = ($incomingScreen !== '' && $incomingScreen !== (string) ($existing->current_screen ?? ''));
            $stateChanged = ($incomingState !== (string) ($existing->app_state ?? 'foreground'));

            if ($ageSec >= 20 || $screenChanged || $stateChanged) {
                $updates = [
                    'last_seen_at' => $now,
                    'app_state' => $incomingState,
                    'updated_at' => $now,
                ];
                if ($incomingScreen !== '') {
                    $updates['current_screen'] = $incomingScreen;
                } elseif (empty($existing->current_screen)) {
                    $updates['current_screen'] = 'الرئيسية';
                }
                if ($meta['device_name'] !== '' && (empty($existing->device_name) || $existing->device_name === 'جهاز جوال')) {
                    $updates['device_name'] = $meta['device_name'];
                }
                if ($meta['device_platform'] !== '' && (empty($existing->device_platform) || $existing->device_platform === 'mobile')) {
                    $updates['device_platform'] = $meta['device_platform'];
                }
                DB::table('user_device_sessions')
                    ->where('user_id', $userId)
                    ->update($updates);
            }
        } catch (\Throwable $e) {
        }

        return [
            'valid' => true,
            'code_key' => 'session_valid',
            'message' => 'OK',
        ];
    }

    /**
     * Ultra-lightweight presence & screen transition updater (`POST /api/auth/session/presence`).
     * Single indexed row check + update (< 1ms), zero joins.
     *
     * @return array{valid: bool, code_key: string, message: string}
     */
    public static function updatePresence(int $userId, ?string $plainToken, ?Request $request = null): array
    {
        self::ensureSchema();

        if ($userId <= 0) {
            return [
                'valid' => false,
                'code_key' => 'invalid_user',
                'message' => 'بيانات الجلسة غير صالحة.',
            ];
        }

        $existing = DB::table('user_device_sessions')
            ->where('user_id', $userId)
            ->first();

        if (!$existing) {
            return [
                'valid' => true,
                'code_key' => 'legacy_untracked',
                'message' => 'OK',
            ];
        }

        if (!empty($existing->revoked_at) || empty($existing->session_token_hash)) {
            $reason = (string) ($existing->revoked_reason ?? 'session_revoked');
            return [
                'valid' => false,
                'code_key' => $reason === 'user_logout' ? 'session_logged_out' : 'session_revoked',
                'message' => 'انتهت صلاحية الجلسة الحالية، يرجى تسجيل الدخول مجدداً.',
            ];
        }

        $cleanToken = trim((string) $plainToken);
        if ($cleanToken === '' || !hash_equals((string) $existing->session_token_hash, hash('sha256', $cleanToken))) {
            return [
                'valid' => false,
                'code_key' => 'session_replaced',
                'message' => 'تم تسجيل الدخول إلى حسابك من جهاز آخر، تم إنهاء الجلسة الحالية لحماية حسابك.',
            ];
        }

        try {
            $now = Carbon::now();
            $meta = self::extractDeviceMeta($request);
            $newState = $meta['app_state'] !== '' ? $meta['app_state'] : 'foreground';

            $updates = [
                'last_seen_at' => $now,
                'app_state' => $newState,
                'updated_at' => $now,
            ];

            if ($meta['current_screen'] !== '') {
                $updates['current_screen'] = $meta['current_screen'];
            } elseif (empty($existing->current_screen)) {
                $updates['current_screen'] = 'الرئيسية';
            }

            if ($meta['has_explicit_device_name'] || empty($existing->device_name)) {
                $updates['device_name'] = $meta['device_name'];
            }
            if ($meta['has_explicit_platform'] || empty($existing->device_platform)) {
                $updates['device_platform'] = $meta['device_platform'];
            }
            if (!empty($meta['ip'])) {
                $updates['ip_address'] = $meta['ip'];
            }

            DB::table('user_device_sessions')
                ->where('user_id', $userId)
                ->update($updates);
        } catch (\Throwable $e) {
        }

        return [
            'valid' => true,
            'code_key' => 'presence_updated',
            'message' => 'OK',
        ];
    }

    /**
     * Marks the user's session as cleanly logged out when they press Logout on their own active device.
     */
    public static function logoutOwnSession(int $userId, ?string $plainToken): void
    {
        self::ensureSchema();
        if ($userId <= 0 || trim((string) $plainToken) === '') {
            return;
        }

        $existing = DB::table('user_device_sessions')
            ->where('user_id', $userId)
            ->first();

        if (!$existing || empty($existing->session_token_hash)) {
            return;
        }

        if (hash_equals((string) $existing->session_token_hash, hash('sha256', trim((string) $plainToken)))) {
            DB::table('user_device_sessions')
                ->where('user_id', $userId)
                ->update([
                    'session_token_hash' => null,
                    'app_state' => 'offline',
                    'revoked_at' => Carbon::now(),
                    'revoked_reason' => 'user_logout',
                    'updated_at' => Carbon::now(),
                ]);

            try {
                User::where('id', $userId)->update(['token' => '']);
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Force-revoke a user's active mobile device session from the Admin Control Panel (/all/users)
     * and push an immediate force-logout signal to their phone.
     */
    public static function revokeByAdmin(User $user): void
    {
        self::ensureSchema();
        $now = Carbon::now();

        $existing = DB::table('user_device_sessions')
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            DB::table('user_device_sessions')
                ->where('user_id', $user->id)
                ->update([
                    'session_token_hash' => null,
                    'app_state' => 'offline',
                    'revoked_at' => $now,
                    'revoked_reason' => 'admin_revoked',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('user_device_sessions')->insert([
                'user_id' => $user->id,
                'session_token_hash' => null,
                'app_state' => 'offline',
                'revoked_at' => $now,
                'revoked_reason' => 'admin_revoked',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $oldFcmToken = trim((string) ($user->token ?? ''));
        if ($oldFcmToken !== '' && !in_array(strtolower($oldFcmToken), ['non', 'null'], true)) {
            try {
                $user->token = '';
                $user->save();
            } catch (\Throwable $e) {
            }

            try {
                (new FirebaseNotificationService())->sendForceLogoutPush(
                    $oldFcmToken,
                    (int) $user->id,
                    'تم إنهاء جلسة تسجيل الدخول الحالية من قِبل إدارة تطبيق مراقد، يرجى تسجيل الدخول مجدداً.',
                    'session_revoked'
                );
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Formats an elapsed seconds integer into concise Arabic relative time using Western digits (0123456789).
     */
    public static function formatArabicAgoWestern(?int $ageSec): string
    {
        if ($ageSec === null) {
            return '';
        }
        if ($ageSec <= 8) {
            return 'الآن';
        }
        if ($ageSec < 60) {
            return 'منذ ' . $ageSec . ' ث';
        }
        $mins = (int) floor($ageSec / 60);
        if ($mins < 60) {
            return $mins === 1 ? 'منذ دقيقة' : ('منذ ' . $mins . ' د');
        }
        $hours = (int) floor($mins / 60);
        if ($hours < 24) {
            return $hours === 1 ? 'منذ ساعة' : ('منذ ' . $hours . ' س');
        }
        $days = (int) floor($hours / 24);
        return $days === 1 ? 'منذ يوم' : ('منذ ' . $days . ' يوم');
    }

    /**
     * Formats a Carbon timestamp into Kuwait local clock (`01:15 م` / `2026-12-28 01:15 م`) with Western digits.
     *
     * @return array{clock: string, clock_sec: string, full: string}
     */
    public static function formatKuwaitClock(Carbon $dt): array
    {
        $kw = $dt->copy()->setTimezone('Asia/Kuwait');
        $ampm = $kw->format('A') === 'AM' ? 'ص' : 'م';
        $clock = $kw->format('h:i') . ' ' . $ampm;
        $clockSec = $kw->format('h:i:s') . ' ' . $ampm;
        $full = $kw->format('Y-m-d') . ' • ' . $clock;

        return [
            'clock' => $clock,
            'clock_sec' => $clockSec,
            'full' => $full,
        ];
    }

    /**
     * Classifies a `user_device_sessions` row into standardized presence metadata
     * shared across the Main Dashboard live widget and `/all/users`.
     */
    public static function formatSessionPresence($ds, ?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        $hasActiveSession = ($ds !== null && !empty($ds->session_token_hash) && empty($ds->revoked_at));

        $lastSeen = null;
        if ($ds !== null && !empty($ds->last_seen_at)) {
            try {
                $lastSeen = Carbon::parse($ds->last_seen_at);
            } catch (\Throwable $e) {
                $lastSeen = null;
            }
        }

        $ageSec = $lastSeen ? max(0, $now->getTimestamp() - $lastSeen->getTimestamp()) : null;
        $appState = strtolower(trim((string) ($ds->app_state ?? 'foreground')));
        $currentScreen = trim((string) ($ds->current_screen ?? ''));
        if ($currentScreen === '' && $hasActiveSession) {
            $currentScreen = 'الرئيسية';
        }

        $presenceState = 'offline';
        $presenceLabel = 'غير متصل';

        if ($hasActiveSession && $ageSec !== null) {
            if ($ageSec <= self::ONLINE_WINDOW_SECONDS && !in_array($appState, ['background', 'offline'], true)) {
                $presenceState = 'online';
                $presenceLabel = 'متصل الآن';
            } elseif ($ageSec <= self::IDLE_WINDOW_SECONDS && $appState !== 'offline') {
                $presenceState = 'idle';
                $presenceLabel = ($appState === 'background') ? 'في الخلفية مؤخراً' : 'نشط قبل قليل';
            } else {
                $presenceState = 'offline';
                $presenceLabel = 'غير متصل حالياً';
            }
        }

        $clockData = $lastSeen ? self::formatKuwaitClock($lastSeen) : ['clock' => '', 'clock_sec' => '', 'full' => ''];

        return [
            'has_active_session' => $hasActiveSession,
            'presence_state' => $presenceState,
            'presence_label' => $presenceLabel,
            'current_screen' => $currentScreen,
            'app_state' => $appState,
            'last_seen_iso' => $lastSeen ? $lastSeen->copy()->utc()->toIso8601String() : '',
            'clock_time' => $clockData['clock'],
            'clock_time_sec' => $clockData['clock_sec'],
            'last_seen_full' => $clockData['full'],
            'ago_seconds' => $ageSec,
            'ago_human' => self::formatArabicAgoWestern($ageSec),
        ];
    }

    /**
     * Builds the real-time Live Presence Snapshot for the Admin Control Panel Dashboard.
     */
    public static function getLivePresenceSnapshot(int $maxActiveRows = 24): array
    {
        self::ensureSchema();
        $now = Carbon::now();

        $serverClock = self::formatKuwaitClock($now);

        if (!Schema::hasTable('user_device_sessions') || !Schema::hasTable('users')) {
            return [
                'online_count' => 0,
                'idle_count' => 0,
                'connected_devices_count' => 0,
                'active_users' => [],
                'recent_users' => [],
                'server_clock' => $serverClock['clock_sec'],
                'server_iso' => $now->copy()->utc()->toIso8601String(),
            ];
        }

        $onlineCutoff = $now->copy()->subSeconds(self::ONLINE_WINDOW_SECONDS);
        $idleCutoff = $now->copy()->subSeconds(self::IDLE_WINDOW_SECONDS);

        $rows = DB::table('user_device_sessions as uds')
            ->join('users as u', 'u.id', '=', 'uds.user_id')
            ->whereNotNull('uds.session_token_hash')
            ->whereNull('uds.revoked_at')
            ->select([
                'uds.user_id',
                'uds.session_token_hash',
                'uds.device_name',
                'uds.device_platform',
                'uds.current_screen',
                'uds.app_state',
                'uds.last_seen_at',
                'uds.revoked_at',
                'u.Name as user_name',
                'u.Tel as user_tel',
                'u.Photo as user_photo',
                'u.role as user_role',
            ])
            ->orderByDesc('uds.last_seen_at')
            ->limit(120)
            ->get();

        $connectedDevicesCount = DB::table('user_device_sessions')
            ->whereNotNull('session_token_hash')
            ->whereNull('revoked_at')
            ->count();

        $onlineCount = DB::table('user_device_sessions')
            ->whereNotNull('session_token_hash')
            ->whereNull('revoked_at')
            ->whereRaw("COALESCE(app_state, 'foreground') NOT IN ('background', 'offline')")
            ->where('last_seen_at', '>=', $onlineCutoff)
            ->count();

        $totalWithinIdleWindow = DB::table('user_device_sessions')
            ->whereNotNull('session_token_hash')
            ->whereNull('revoked_at')
            ->whereRaw("COALESCE(app_state, 'foreground') != 'offline'")
            ->where('last_seen_at', '>=', $idleCutoff)
            ->count();

        $idleCount = max(0, $totalWithinIdleWindow - $onlineCount);

        $activeUsers = [];
        $recentUsers = [];

        foreach ($rows as $row) {
            $presence = self::formatSessionPresence($row, $now);

            $photoFile = trim((string) ($row->user_photo ?? ''));
            $photoUrl = '';
            if ($photoFile !== '' && !in_array(strtolower($photoFile), ['non', 'null'], true)) {
                if (preg_match('#^https?://#i', $photoFile)) {
                    $photoUrl = $photoFile;
                } else {
                    $cleanName = basename($photoFile);
                    if ($cleanName !== '' && is_file(public_path('users/' . $cleanName))) {
                        $photoUrl = url('users/' . rawurlencode($cleanName));
                    }
                }
            }

            $platform = strtolower(trim((string) ($row->device_platform ?: 'mobile')));
            $deviceName = trim((string) ($row->device_name ?: match ($platform) {
                'ios' => 'iPhone / iPad',
                'android' => 'هاتف Android',
                default => 'جهاز جوال',
            }));

            $item = [
                'user_id' => (int) $row->user_id,
                'name' => trim((string) ($row->user_name ?: 'مستخدم #' . $row->user_id)),
                'tel' => trim((string) ($row->user_tel ?? '')),
                'role' => ($row->user_role === 'admin') ? 'admin' : 'user',
                'photo_url' => $photoUrl,
                'device_name' => $deviceName,
                'device_platform' => $platform,
                'current_screen' => $presence['current_screen'] !== '' ? $presence['current_screen'] : 'الرئيسية',
                'presence_state' => $presence['presence_state'],
                'presence_label' => $presence['presence_label'],
                'last_seen_iso' => $presence['last_seen_iso'],
                'clock_time' => $presence['clock_time'],
                'clock_time_sec' => $presence['clock_time_sec'],
                'last_seen_full' => $presence['last_seen_full'],
                'ago_human' => $presence['ago_human'],
                'ago_seconds' => $presence['ago_seconds'],
            ];

            if (in_array($presence['presence_state'], ['online', 'idle'], true)) {
                if (count($activeUsers) < $maxActiveRows) {
                    $activeUsers[] = $item;
                }
            } elseif (count($recentUsers) < 4 && $presence['last_seen_iso'] !== '') {
                $recentUsers[] = $item;
            }
        }

        // Sort active users: online first, then idle, ordered by most recent activity
        usort($activeUsers, function (array $a, array $b): int {
            if ($a['presence_state'] !== $b['presence_state']) {
                return $a['presence_state'] === 'online' ? -1 : 1;
            }
            return ($a['ago_seconds'] ?? 999999) <=> ($b['ago_seconds'] ?? 999999);
        });

        return [
            'online_count' => $onlineCount,
            'idle_count' => $idleCount,
            'connected_devices_count' => $connectedDevicesCount,
            'active_users' => $activeUsers,
            'recent_users' => $recentUsers,
            'server_clock' => $serverClock['clock_sec'],
            'server_iso' => $now->copy()->utc()->toIso8601String(),
        ];
    }
}
