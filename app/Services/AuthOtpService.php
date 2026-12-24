<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class AuthOtpService
{
    public const OTP_TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 30;
    public const REGISTER_RESEND_COOLDOWN_SECONDS = 45;
    public const REGISTER_HOURLY_LIMIT_PER_PHONE = 6;
    public const REGISTER_HOURLY_LIMIT_PER_IP = 15;
    public const REGISTER_VERIFIED_TOKEN_TTL_MINUTES = 15;
    public const REVIEW_DEMO_PHONE = '+96594959092';
    public const REVIEW_DEMO_OTP = '111111';

    /**
     * Auto-ensure the otp_verifications table exists so deployment never crashes
     * even if `php artisan migrate` has not been executed yet.
     */
    public static function ensureSchema(): void
    {
        if (Schema::hasTable('otp_verifications')) {
            return;
        }

        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('channel', 32)->default('phone');
            $table->string('destination', 190)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Normalize phone string into canonical +<digits> format.
     */
    public static function normalizePhone(?string $raw): string
    {
        $s = trim((string) $raw);
        if ($s === '') {
            return '';
        }
        // Convert Eastern Arabic / Persian numerals to Western ASCII digits
        $s = strtr($s, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $digits = preg_replace('/[^0-9]/', '', $s) ?? '';
        if ($digits === '') {
            return '';
        }
        // Handle leading international 00 prefix (e.g. 00965... -> +965...)
        if (str_starts_with($digits, '00') && strlen($digits) > 8) {
            $digits = substr($digits, 2);
        }
        return '+' . $digits;
    }

    public static function normalizeEmail(?string $raw): string
    {
        return mb_strtolower(trim((string) $raw));
    }

    public static function findUserByPhone(string $rawPhone): ?User
    {
        $normalized = self::normalizePhone($rawPhone);
        if ($normalized === '') {
            return null;
        }
        $digitsOnly = ltrim($normalized, '+');
        if ($digitsOnly === '') {
            return null;
        }

        $cleanSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(Tel), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '')";
        $digitsSql = "CASE
            WHEN SUBSTR($cleanSql, 1, 1) = '+' THEN SUBSTR($cleanSql, 2)
            WHEN SUBSTR($cleanSql, 1, 2) = '00' THEN SUBSTR($cleanSql, 3)
            ELSE $cleanSql
        END";

        return User::whereNotNull('Tel')
            ->whereRaw("$digitsSql = ?", [$digitsOnly])
            ->first();
    }

    public static function findUserByEmail(string $rawEmail): ?User
    {
        $email = self::normalizeEmail($rawEmail);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return User::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
    }

    public static function maskEmail(string $email): string
    {
        $email = trim($email);
        if (!str_contains($email, '@')) {
            return '';
        }
        [$local, $domain] = explode('@', $email, 2);
        $len = mb_strlen($local);
        if ($len <= 2) {
            $maskedLocal = mb_substr($local, 0, 1) . '***';
        } else {
            $maskedLocal = mb_substr($local, 0, 2) . str_repeat('*', min(5, max(2, $len - 2)));
        }
        return $maskedLocal . '@' . $domain;
    }

    /**
     * Request & dispatch a server-generated 6-digit OTP without exposing
     * external messaging gateway details to the end user.
     *
     * @return array{success: bool, http_status: int, code_key: string, message: string, masked_email?: ?string, retry_after?: int}
     */
    public function requestOtp(string $mode, ?string $rawPhone, ?string $rawEmail, ?string $ip = null): array
    {
        self::ensureSchema();

        $mode = ($mode === 'email') ? 'email' : 'phone';
        $user = null;
        $destination = '';

        if ($mode === 'email') {
            $email = self::normalizeEmail($rawEmail);
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'http_status' => 422,
                    'code_key' => 'invalid_email',
                    'message' => 'يرجى إدخال بريد إلكتروني صحيح.',
                ];
            }
            $user = self::findUserByEmail($email);
            $destination = $email;
            if (!$user) {
                return [
                    'success' => false,
                    'http_status' => 404,
                    'code_key' => 'user_not_found',
                    'message' => 'لا يوجد مستخدم مسجّل بهذا البريد الإلكتروني.',
                ];
            }
        } else {
            $phone = self::normalizePhone($rawPhone);
            if ($phone === '' || strlen($phone) < 8) {
                return [
                    'success' => false,
                    'http_status' => 422,
                    'code_key' => 'invalid_phone',
                    'message' => 'يرجى إدخال رقم هاتف صحيح.',
                ];
            }
            $user = self::findUserByPhone($phone);
            $destination = $phone;
            if (!$user) {
                return [
                    'success' => false,
                    'http_status' => 404,
                    'code_key' => 'user_not_found',
                    'message' => 'لا يوجد مستخدم مسجّل بهذا الرقم.',
                ];
            }
        }

        if (strtolower((string) ($user->status ?? '')) === 'inactive') {
            return [
                'success' => false,
                'http_status' => 403,
                'code_key' => 'account_inactive',
                'message' => 'الحساب مسجّل ولكن غير مفعّل بعد، يرجى التواصل مع الإدارة لتفعيل الحساب.',
            ];
        }

        // Email login: admin activation is sufficient — allow direct login without sending an Email OTP
        if ($mode === 'email') {
            $sessionPhone = self::normalizePhone($user->Tel ?? '');
            if ($sessionPhone === '') {
                $sessionPhone = self::normalizeEmail($user->email ?? '');
            }

            return [
                'success' => true,
                'http_status' => 200,
                'code_key' => 'direct_email_login',
                'direct_login' => true,
                'message' => 'تم تسجيل الدخول بنجاح.',
                'session_phone' => $sessionPhone,
                'user' => [
                    'id' => $user->id,
                    'Name' => $user->Name,
                    'Tel' => $user->Tel,
                    'email' => $user->email,
                    'Tel2' => $user->Tel2,
                    'Photo' => $user->Photo,
                    'role' => $user->role,
                    'status' => $user->status,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
            ];
        }

        // Enforce lightweight resend cooldown to prevent accidental double-taps/spam
        $recent = DB::table('otp_verifications')
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if ($recent && !empty($recent->created_at)) {
            $elapsed = Carbon::parse($recent->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed >= 0 && $elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $wait = self::RESEND_COOLDOWN_SECONDS - (int) $elapsed;
                return [
                    'success' => false,
                    'http_status' => 429,
                    'code_key' => 'cooldown',
                    'retry_after' => $wait,
                    'message' => "تم إرسال رمز التحقق مؤخراً، يرجى الانتظار {$wait} ثانية قبل إعادة المحاولة.",
                ];
            }
        }

        // Support App Store Review account (+96594959092 or .env-configured review account):
        // Always generate & dispatch a real random OTP so the sent code works normally,
        // while also accepting the review static code (111111) during verifyOtp.
        $reviewCode = $this->resolveConfiguredReviewOtp($user, $destination);
        $otpCode = (string) random_int(100000, 999999);
        $isReviewAccount = ($reviewCode !== null);

        // Invalidate previous pending codes for this user
        DB::table('otp_verifications')
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        DB::table('otp_verifications')->insert([
            'user_id' => $user->id,
            'channel' => $mode,
            'destination' => $destination,
            'code_hash' => Hash::make($otpCode),
            'attempts' => 0,
            'expires_at' => Carbon::now()->addMinutes(self::OTP_TTL_MINUTES),
            'verified_at' => null,
            'ip_address' => $ip ? substr($ip, 0, 64) : null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // Dispatch OTP via appropriate channel(s) silently from the server
        $phoneSent = false;
        $emailSent = false;
        $userEmail = self::normalizeEmail($user->email ?? '');
        $hasValidUserEmail = ($userEmail !== '' && filter_var($userEmail, FILTER_VALIDATE_EMAIL));

        if ($mode === 'email') {
            $emailSent = $this->sendEmailOtp($userEmail, (string) ($user->Name ?? ''), $otpCode);
            if (!$emailSent && !$isReviewAccount) {
                return [
                    'success' => false,
                    'http_status' => 503,
                    'code_key' => 'email_delivery_failed',
                    'message' => 'تعذّر إرسال رمز التحقق إلى البريد الإلكتروني حالياً، يرجى المحاولة عبر رقم الهاتف أو المحاولة لاحقاً.',
                ];
            }
        } else {
            // Primary mode: Phone number
            $phoneSent = $this->sendPhoneGatewayOtp($destination, $otpCode);

            // Also send an automatic copy to the user's registered email if configured & valid
            if ($hasValidUserEmail && $this->isRealMailerConfigured()) {
                $emailSent = $this->sendEmailOtp($userEmail, (string) ($user->Name ?? ''), $otpCode);
            }

            if (!$phoneSent && !$emailSent && !$isReviewAccount) {
                Log::warning('AuthOtpService: all delivery channels failed for phone login', [
                    'user_id' => $user->id,
                ]);
                return [
                    'success' => false,
                    'http_status' => 503,
                    'code_key' => 'delivery_failed',
                    'message' => 'تعذّر إرسال رمز التحقق حالياً، يرجى المحاولة مرة أخرى بعد قليل.',
                ];
            }
        }

        $maskedEmail = ($emailSent && $hasValidUserEmail) ? self::maskEmail($userEmail) : null;

        if ($mode === 'email') {
            $msg = $maskedEmail
                ? "سوف يصلك كود التحقق الآن على بريدك الإلكتروني ({$maskedEmail})."
                : 'سوف يصلك كود التحقق الآن على بريدك الإلكتروني.';
        } elseif ($phoneSent && $emailSent && $maskedEmail) {
            $msg = "سوف يصلك كود التحقق الآن، كما تم إرسال نسخة إلى بريدك الإلكتروني ({$maskedEmail}).";
        } elseif (!$phoneSent && $emailSent && $maskedEmail) {
            $msg = "سوف يصلك كود التحقق الآن على بريدك الإلكتروني المسجّل ({$maskedEmail}).";
        } else {
            $msg = 'سوف يصلك كود التحقق الآن، يرجى إدخاله لإتمام تسجيل الدخول.';
        }

        return [
            'success' => true,
            'http_status' => 200,
            'code_key' => 'otp_sent',
            'message' => $msg,
            'masked_email' => $maskedEmail,
            'expires_in' => self::OTP_TTL_MINUTES * 60,
            'retry_after' => self::RESEND_COOLDOWN_SECONDS,
        ];
    }

    /**
     * Verify the 6-digit OTP code on the server and return the authenticated user record.
     *
     * @return array{success: bool, http_status: int, code_key: string, message: string, user?: array, session_phone?: string}
     */
    public function verifyOtp(string $mode, ?string $rawPhone, ?string $rawEmail, string $rawCode): array
    {
        self::ensureSchema();

        $mode = ($mode === 'email') ? 'email' : 'phone';
        $code = preg_replace('/[^0-9]/', '', strtr(trim($rawCode), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ])) ?? '';

        if (strlen($code) !== 6) {
            return [
                'success' => false,
                'http_status' => 422,
                'code_key' => 'invalid_code_format',
                'message' => 'يرجى إدخال رمز التحقق المكوّن من 6 أرقام.',
            ];
        }

        $user = ($mode === 'email')
            ? self::findUserByEmail((string) $rawEmail)
            : self::findUserByPhone((string) $rawPhone);

        if (!$user) {
            return [
                'success' => false,
                'http_status' => 404,
                'code_key' => 'user_not_found',
                'message' => 'تعذّر العثور على الحساب، يرجى التحقق من البيانات والمحاولة مجدداً.',
            ];
        }

        if (strtolower((string) ($user->status ?? '')) === 'inactive') {
            return [
                'success' => false,
                'http_status' => 403,
                'code_key' => 'account_inactive',
                'message' => 'الحساب غير مفعّل بعد، يرجى التواصل مع الإدارة لتفعيل الحساب.',
            ];
        }

        $destination = ($mode === 'email')
            ? self::normalizeEmail($rawEmail)
            : self::normalizePhone($rawPhone);

        $allowedReviewCodes = $this->resolveAllowedReviewOtps($user, $destination);
        $isValidReviewStaticCode = false;
        foreach ($allowedReviewCodes as $allowedCode) {
            if (hash_equals($allowedCode, $code)) {
                $isValidReviewStaticCode = true;
                break;
            }
        }

        $record = DB::table('otp_verifications')
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if ($isValidReviewStaticCode) {
            if ($record) {
                DB::table('otp_verifications')
                    ->where('id', $record->id)
                    ->update([
                        'verified_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
            }
        } else {
            if (!$record) {
                return [
                    'success' => false,
                    'http_status' => 400,
                    'code_key' => 'otp_missing',
                    'message' => 'لا يوجد رمز تحقق نشط حالياً، يرجى طلب كود جديد.',
                ];
            }

            if (Carbon::parse($record->expires_at)->isPast()) {
                DB::table('otp_verifications')->where('id', $record->id)->delete();
                return [
                    'success' => false,
                    'http_status' => 400,
                    'code_key' => 'otp_expired',
                    'message' => 'انتهت صلاحية رمز التحقق، يرجى طلب كود جديد.',
                ];
            }

            if ((int) $record->attempts >= self::MAX_ATTEMPTS) {
                DB::table('otp_verifications')->where('id', $record->id)->delete();
                return [
                    'success' => false,
                    'http_status' => 429,
                    'code_key' => 'too_many_attempts',
                    'message' => 'تم تجاوز الحد المسموح للمحاولات، يرجى طلب كود تحقق جديد.',
                ];
            }

            if (!Hash::check($code, (string) $record->code_hash)) {
                DB::table('otp_verifications')
                    ->where('id', $record->id)
                    ->increment('attempts');

                $remaining = max(0, self::MAX_ATTEMPTS - ((int) $record->attempts + 1));
                return [
                    'success' => false,
                    'http_status' => 400,
                    'code_key' => 'otp_invalid',
                    'message' => $remaining > 0
                        ? "رمز التحقق غير صحيح، يرجى التأكد وإعادة المحاولة (متبقي {$remaining} محاولات)."
                        : 'رمز التحقق غير صحيح، يرجى طلب كود جديد.',
                ];
            }

            DB::table('otp_verifications')
                ->where('id', $record->id)
                ->update([
                    'verified_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
        }

        $sessionPhone = self::normalizePhone($user->Tel ?? '');
        if ($sessionPhone === '') {
            $sessionPhone = self::normalizeEmail($user->email ?? '');
        }

        return [
            'success' => true,
            'http_status' => 200,
            'code_key' => 'verified',
            'message' => 'تم التحقق بنجاح.',
            'session_phone' => $sessionPhone,
            'user' => [
                'id' => $user->id,
                'Name' => $user->Name,
                'Tel' => $user->Tel,
                'email' => $user->email,
                'Tel2' => $user->Tel2,
                'Photo' => $user->Photo,
                'role' => $user->role,
                'status' => $user->status,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
        ];
    }

    /**
     * Step 1 of phone-based registration:
     * Validates phone (+ optional email), rejects duplicates BEFORE sending any OTP,
     * enforces cooldown & hourly rate limits, and sends a 6-digit verification code.
     */
    public function requestRegisterPhoneOtp(?string $rawPhone, ?string $rawEmail = null, ?string $ip = null): array
    {
        self::ensureSchema();

        $phone = self::normalizePhone($rawPhone);
        if ($phone === '' || strlen(ltrim($phone, '+')) < 7) {
            return [
                'success' => false,
                'http_status' => 422,
                'code_key' => 'invalid_phone',
                'message' => 'يرجى إدخال رقم هاتف صحيح.',
            ];
        }

        $email = self::normalizeEmail($rawEmail);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'http_status' => 422,
                'code_key' => 'invalid_email',
                'message' => 'الرجاء إدخال بريد إلكتروني صحيح.',
            ];
        }

        $phoneDuplicate = self::findUserByPhone($phone) !== null;
        $emailDuplicate = ($email !== '' && self::findUserByEmail($email) !== null);

        if ($phoneDuplicate && $emailDuplicate) {
            return [
                'success' => false,
                'http_status' => 409,
                'code_key' => 'duplicate_both',
                'message' => 'البريد الإلكتروني ورقم الهاتف مسجّلان مسبقاً في التطبيق. يرجى تسجيل الدخول أو استخدام بيانات مختلفة.',
            ];
        }

        if ($emailDuplicate) {
            return [
                'success' => false,
                'http_status' => 409,
                'code_key' => 'duplicate_email',
                'message' => 'البريد الإلكتروني مسجّل مسبقاً لحساب آخر، يرجى استخدام بريد إلكتروني مختلف.',
            ];
        }

        if ($phoneDuplicate) {
            return [
                'success' => false,
                'http_status' => 409,
                'code_key' => 'duplicate_phone',
                'message' => 'رقم الهاتف مسجّل مسبقاً في التطبيق، يرجى تسجيل الدخول به أو استخدام رقم هاتف آخر.',
            ];
        }

        // Resend cooldown per phone number
        $recent = DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_phone')
            ->where('destination', $phone)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if ($recent && !empty($recent->created_at)) {
            $elapsed = Carbon::parse($recent->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed >= 0 && $elapsed < self::REGISTER_RESEND_COOLDOWN_SECONDS) {
                $wait = self::REGISTER_RESEND_COOLDOWN_SECONDS - (int) $elapsed;
                return [
                    'success' => false,
                    'http_status' => 429,
                    'code_key' => 'cooldown',
                    'retry_after' => $wait,
                    'message' => "تم إرسال رمز التحقق مؤخراً، يرجى الانتظار {$wait} ثانية قبل إعادة المحاولة.",
                ];
            }
        }

        // Hourly rate limits to protect gateway from spam/abuse
        $oneHourAgo = Carbon::now()->subHour();
        $phoneCountLastHour = DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_phone')
            ->where('destination', $phone)
            ->where('created_at', '>=', $oneHourAgo)
            ->count();

        if ($phoneCountLastHour >= self::REGISTER_HOURLY_LIMIT_PER_PHONE) {
            return [
                'success' => false,
                'http_status' => 429,
                'code_key' => 'rate_limited',
                'message' => 'تم تجاوز الحد المسموح لطلبات التحقق مؤقتاً، يرجى المحاولة بعد قليل.',
            ];
        }

        $safeIp = $ip ? substr(trim($ip), 0, 64) : null;
        if ($safeIp !== null && $safeIp !== '') {
            $ipCountLastHour = DB::table('otp_verifications')
                ->where('user_id', 0)
                ->where('channel', 'register_phone')
                ->where('ip_address', $safeIp)
                ->where('created_at', '>=', $oneHourAgo)
                ->count();

            if ($ipCountLastHour >= self::REGISTER_HOURLY_LIMIT_PER_IP) {
                return [
                    'success' => false,
                    'http_status' => 429,
                    'code_key' => 'rate_limited',
                    'message' => 'تم تجاوز الحد المسموح لطلبات التحقق مؤقتاً، يرجى المحاولة بعد قليل.',
                ];
            }
        }

        // Optional App Store Review static test phone support via .env
        $reviewOtp = $this->resolveRegisterReviewOtp($phone);
        $otpCode = $reviewOtp ?? (string) random_int(100000, 999999);
        $isReviewBypass = ($reviewOtp !== null);

        // Invalidate previous unverified registration OTPs for this phone
        DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_phone')
            ->where('destination', $phone)
            ->whereNull('verified_at')
            ->delete();

        $insertedId = DB::table('otp_verifications')->insertGetId([
            'user_id' => 0,
            'channel' => 'register_phone',
            'destination' => $phone,
            'code_hash' => Hash::make($otpCode),
            'attempts' => 0,
            'expires_at' => Carbon::now()->addMinutes(self::OTP_TTL_MINUTES),
            'verified_at' => null,
            'ip_address' => $safeIp,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $sent = $isReviewBypass ? true : $this->sendPhoneGatewayOtp($phone, $otpCode);
        if (!$sent) {
            // Remove failed record so cooldown does not block an immediate retry
            DB::table('otp_verifications')->where('id', $insertedId)->delete();
            return [
                'success' => false,
                'http_status' => 503,
                'code_key' => 'delivery_failed',
                'message' => 'تعذّر إرسال رمز التحقق حالياً، يرجى التأكد من صحة رقم الهاتف والمحاولة مرة أخرى.',
            ];
        }

        return [
            'success' => true,
            'http_status' => 200,
            'code_key' => 'otp_sent',
            'message' => 'سوف يصلك كود التحقق الآن لتأكيد رقم هاتفك، يرجى إدخاله لإتمام إنشاء الحساب.',
            'expires_in' => self::OTP_TTL_MINUTES * 60,
            'retry_after' => self::REGISTER_RESEND_COOLDOWN_SECONDS,
        ];
    }

    /**
     * Step 2 of phone-based registration:
     * Verifies the 6-digit code and returns a single-use cryptographic verification_token
     * valid for 15 minutes and bound strictly to the verified phone number.
     */
    public function verifyRegisterPhoneOtp(?string $rawPhone, string $rawCode): array
    {
        self::ensureSchema();

        $phone = self::normalizePhone($rawPhone);
        if ($phone === '' || strlen(ltrim($phone, '+')) < 7) {
            return [
                'success' => false,
                'http_status' => 422,
                'code_key' => 'invalid_phone',
                'message' => 'يرجى إدخال رقم هاتف صحيح.',
            ];
        }

        $code = preg_replace('/[^0-9]/', '', strtr(trim($rawCode), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ])) ?? '';

        if (!preg_match('/^\d{6}$/', $code)) {
            return [
                'success' => false,
                'http_status' => 422,
                'code_key' => 'invalid_code_format',
                'message' => 'يرجى إدخال رمز التحقق المكوّن من 6 أرقام.',
            ];
        }

        $record = DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_phone')
            ->where('destination', $phone)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return [
                'success' => false,
                'http_status' => 400,
                'code_key' => 'otp_not_found',
                'message' => 'لا يوجد رمز تحقق فعّال لهذا الرقم، يرجى طلب كود جديد.',
            ];
        }

        if (Carbon::now()->greaterThan(Carbon::parse($record->expires_at))) {
            return [
                'success' => false,
                'http_status' => 400,
                'code_key' => 'otp_expired',
                'message' => 'انتهت صلاحية رمز التحقق، يرجى طلب كود جديد.',
            ];
        }

        if ((int) $record->attempts >= self::MAX_ATTEMPTS) {
            return [
                'success' => false,
                'http_status' => 429,
                'code_key' => 'too_many_attempts',
                'message' => 'تم تجاوز الحد المسموح للمحاولات، يرجى طلب كود تحقق جديد.',
            ];
        }

        if (!Hash::check($code, (string) $record->code_hash)) {
            DB::table('otp_verifications')
                ->where('id', $record->id)
                ->increment('attempts');

            $remaining = max(0, self::MAX_ATTEMPTS - ((int) $record->attempts + 1));
            return [
                'success' => false,
                'http_status' => 400,
                'code_key' => 'otp_invalid',
                'message' => $remaining > 0
                    ? "رمز التحقق غير صحيح، يرجى التأكد وإعادة المحاولة (متبقي {$remaining} محاولات)."
                    : 'رمز التحقق غير صحيح، يرجى طلب كود جديد.',
            ];
        }

        DB::table('otp_verifications')
            ->where('id', $record->id)
            ->update([
                'verified_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

        // Issue a single-use cryptographic proof token bound to this exact phone number
        $verificationToken = bin2hex(random_bytes(32));
        DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_verified')
            ->where('destination', $phone)
            ->whereNull('verified_at')
            ->delete();

        DB::table('otp_verifications')->insert([
            'user_id' => 0,
            'channel' => 'register_verified',
            'destination' => $phone,
            'code_hash' => hash('sha256', $verificationToken),
            'attempts' => 0,
            'expires_at' => Carbon::now()->addMinutes(self::REGISTER_VERIFIED_TOKEN_TTL_MINUTES),
            'verified_at' => null,
            'ip_address' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        return [
            'success' => true,
            'http_status' => 200,
            'code_key' => 'phone_verified',
            'message' => 'تم تأكيد رقم الهاتف بنجاح.',
            'verification_token' => $verificationToken,
        ];
    }

    /**
     * Atomically verifies and consumes a single-use registration phone verification token.
     */
    public static function consumeRegisterVerificationToken(string $rawPhone, string $rawToken): bool
    {
        self::ensureSchema();

        $phone = self::normalizePhone($rawPhone);
        $token = trim($rawToken);
        if ($phone === '' || $token === '') {
            return false;
        }

        $tokenHash = hash('sha256', $token);
        $record = DB::table('otp_verifications')
            ->where('user_id', 0)
            ->where('channel', 'register_verified')
            ->where('destination', $phone)
            ->where('code_hash', $tokenHash)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return false;
        }

        if (Carbon::now()->greaterThan(Carbon::parse($record->expires_at))) {
            return false;
        }

        $affected = DB::table('otp_verifications')
            ->where('id', $record->id)
            ->whereNull('verified_at')
            ->update([
                'verified_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

        return $affected === 1;
    }

    private function resolveRegisterReviewOtp(string $normalizedPhone): ?string
    {
        $reviewOtp = trim((string) env('APPLE_REVIEW_OTP', ''));
        if (!preg_match('/^\d{6}$/', $reviewOtp)) {
            return null;
        }
        $reviewRegPhone = self::normalizePhone((string) env('APPLE_REVIEW_REGISTER_PHONE', ''));
        if ($reviewRegPhone !== '' && $normalizedPhone === $reviewRegPhone) {
            return $reviewOtp;
        }
        return null;
    }

    /**
     * Returns all allowed static review OTP codes for a review account.
     * For +96594959092, ALWAYS includes 111111 (cannot be overridden by .env),
     * plus any additional 6-digit APPLE_REVIEW_OTP if configured.
     *
     * @return list<string>
     */
    private function resolveAllowedReviewOtps(User $user, string $destination): array
    {
        $userPhone = self::normalizePhone($user->Tel ?? '');
        $userEmail = self::normalizeEmail($user->email ?? '');
        $codes = [];

        $isDemoNumber = ($destination === self::REVIEW_DEMO_PHONE || $userPhone === self::REVIEW_DEMO_PHONE);
        if ($isDemoNumber) {
            $codes[] = self::REVIEW_DEMO_OTP;
        }

        $envOtp = trim((string) env('APPLE_REVIEW_OTP', ''));
        if (preg_match('/^\d{6}$/', $envOtp)) {
            $reviewPhone = self::normalizePhone((string) env('APPLE_REVIEW_PHONE', ''));
            $reviewEmail = self::normalizeEmail((string) env('APPLE_REVIEW_EMAIL', ''));

            if (
                $isDemoNumber
                || ($reviewPhone !== '' && ($destination === $reviewPhone || $userPhone === $reviewPhone))
                || ($reviewEmail !== '' && ($destination === $reviewEmail || $userEmail === $reviewEmail))
            ) {
                $codes[] = $envOtp;
            }
        }

        return array_values(array_unique($codes));
    }

    private function resolveConfiguredReviewOtp(User $user, string $destination): ?string
    {
        $codes = $this->resolveAllowedReviewOtps($user, $destination);
        return $codes[0] ?? null;
    }

    private function isRealMailerConfigured(): bool
    {
        $mailer = strtolower((string) config('mail.default', 'log'));
        return !in_array($mailer, ['log', 'array', ''], true);
    }

    private function sendEmailOtp(string $toEmail, string $userName, string $code): bool
    {
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!$this->isRealMailerConfigured()) {
            Log::info('AuthOtpService: Email OTP skipped because MAIL_MAILER is set to log/array', [
                'to' => self::maskEmail($toEmail),
                'code' => $code,
            ]);
            return (bool) env('OTP_ALLOW_LOG_MAILER', false);
        }

        try {
            $ttl = self::OTP_TTL_MINUTES;
            Mail::send('emails.otp_code', [
                'userName' => $userName !== '' ? $userName : 'عضو عائلة آل معرفي',
                'code' => $code,
                'ttlMinutes' => $ttl,
            ], function ($message) use ($toEmail, $code) {
                $message->to($toEmail)
                    ->subject("رمز التحقق لتطبيق مراقد: {$code}");
            });
            return true;
        } catch (\Throwable $e) {
            Log::error('AuthOtpService: Email OTP dispatch failed', [
                'to' => self::maskEmail($toEmail),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function sendPhoneGatewayOtp(string $normalizedPhone, string $code): bool
    {
        $apiKey = trim((string) env('OTP_PHONE_GATEWAY_KEY', 'ntSEvbZQhmGR'));
        $gatewayUrl = trim((string) env('OTP_PHONE_GATEWAY_URL', 'https://api.textmebot.com/send.php'));

        if ($apiKey === '' || $gatewayUrl === '') {
            return false;
        }

        $messageText = "رمز التحقق لتطبيق مراقد: {$code}";

        foreach (array_unique([$gatewayUrl, str_replace('https://', 'http://', $gatewayUrl)]) as $endpoint) {
            try {
                $response = Http::timeout(10)->get($endpoint, [
                    'recipient' => $normalizedPhone,
                    'apikey' => $apiKey,
                    'text' => $messageText,
                    'json' => 'yes',
                ]);

                if ($response->successful()) {
                    $json = $response->json();
                    if (is_array($json) && strtolower((string) ($json['status'] ?? '')) === 'success') {
                        return true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('AuthOtpService: phone gateway attempt failed', [
                    'endpoint' => parse_url($endpoint, PHP_URL_HOST),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return false;
    }
}
