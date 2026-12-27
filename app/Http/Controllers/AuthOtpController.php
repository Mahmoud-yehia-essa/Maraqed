<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthOtpService;
use App\Services\DeviceSessionService;
use Illuminate\Http\Request;

class AuthOtpController extends Controller
{
    public function __construct(private readonly AuthOtpService $otpService)
    {
    }

    /**
     * POST /api/auth/otp/request
     * Body: { mode: "phone"|"email", phone?: "+965...", email?: "..." }
     */
    public function requestOtp(Request $request)
    {
        $mode = $request->input('mode') === 'email' ? 'email' : 'phone';
        $phone = $request->input('phone');
        $email = $request->input('email');

        $result = $this->otpService->requestOtp($mode, $phone, $email, $request->ip());

        $sessionToken = null;
        if (
            !empty($result['success']) &&
            !empty($result['direct_login']) &&
            !empty($result['user']['id'])
        ) {
            $userModel = User::find((int) $result['user']['id']);
            if ($userModel) {
                $sessionToken = DeviceSessionService::issueExclusiveSession($userModel, $request);
            }
        }

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'direct_login' => $result['direct_login'] ?? false,
            'message' => $result['message'],
            'masked_email' => $result['masked_email'] ?? null,
            'expires_in' => $result['expires_in'] ?? null,
            'retry_after' => $result['retry_after'] ?? null,
            'session_phone' => $result['session_phone'] ?? null,
            'session_token' => $sessionToken,
            'user' => $result['user'] ?? null,
        ], $result['http_status'], [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/otp/verify
     * Body: { mode: "phone"|"email", phone?: "+965...", email?: "...", code: "123456" }
     */
    public function verifyOtp(Request $request)
    {
        $mode = $request->input('mode') === 'email' ? 'email' : 'phone';
        $phone = $request->input('phone');
        $email = $request->input('email');
        $code = (string) $request->input('code', '');

        $result = $this->otpService->verifyOtp($mode, $phone, $email, $code);

        $sessionToken = null;
        if (!empty($result['success']) && !empty($result['user']['id'])) {
            $userModel = User::find((int) $result['user']['id']);
            if ($userModel) {
                $sessionToken = DeviceSessionService::issueExclusiveSession($userModel, $request);
            }
        }

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'message' => $result['message'],
            'session_phone' => $result['session_phone'] ?? null,
            'session_token' => $sessionToken,
            'user' => $result['user'] ?? null,
        ], $result['http_status'], [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/register/otp/request
     * Body: { phone: "+965...", email?: "..." }
     */
    public function requestRegisterOtp(Request $request)
    {
        $phone = $request->input('phone');
        $email = $request->input('email');

        $result = $this->otpService->requestRegisterPhoneOtp($phone, $email, $request->ip());

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'message' => $result['message'],
            'expires_in' => $result['expires_in'] ?? null,
            'retry_after' => $result['retry_after'] ?? null,
        ], $result['http_status'], [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/register/otp/verify
     * Body: { phone: "+965...", code: "123456" }
     */
    public function verifyRegisterOtp(Request $request)
    {
        $phone = $request->input('phone');
        $code = (string) $request->input('code', '');

        $result = $this->otpService->verifyRegisterPhoneOtp($phone, $code);

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'message' => $result['message'],
            'verification_token' => $result['verification_token'] ?? null,
        ], $result['http_status'], [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/session/check
     * Validates that the caller's device still holds the exclusive active session for the user.
     */
    public function checkDeviceSession(Request $request)
    {
        $userId = (int) ($request->input('user_id') ?: $request->header('X-Session-User-Id', 0));
        $lookupKey = trim((string) $request->input('session_key', ''));

        $user = null;
        if ($userId > 0) {
            $user = User::find($userId);
        }

        if (!$user && $lookupKey !== '') {
            $user = str_contains($lookupKey, '@')
                ? AuthOtpService::findUserByEmail($lookupKey)
                : AuthOtpService::findUserByPhone($lookupKey);
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'code_key' => 'user_not_found',
                'message' => 'الحساب غير موجود، يرجى تسجيل الدخول مجدداً.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $incomingToken = trim((string) ($request->input('session_token') ?: $request->header('X-Session-Token', '')));
        $validation = DeviceSessionService::validateOrBootstrapSession(
            (int) $user->id,
            $incomingToken,
            $request,
            true
        );

        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'code_key' => $validation['code_key'],
                'message' => $validation['message'],
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $activeToken = $validation['issued_token'] ?? $incomingToken;

        return response()->json([
            'success' => true,
            'code_key' => $validation['code_key'],
            'message' => 'OK',
            'session_token' => $activeToken !== '' ? $activeToken : null,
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
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/session/presence
     * Lightweight non-blocking presence & current-screen reporter from the mobile app.
     */
    public function updateDevicePresence(Request $request)
    {
        $userId = (int) ($request->input('user_id') ?: $request->header('X-Session-User-Id', 0));
        $incomingToken = trim((string) ($request->input('session_token') ?: $request->header('X-Session-Token', '')));

        $result = DeviceSessionService::updatePresence($userId, $incomingToken, $request);

        if (!$result['valid']) {
            return response()->json([
                'success' => false,
                'code_key' => $result['code_key'],
                'message' => $result['message'],
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'success' => true,
            'code_key' => $result['code_key'],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /api/auth/session/logout
     * Explicitly closes the active device session when the user taps Logout.
     */
    public function logoutDeviceSession(Request $request)
    {
        $userId = (int) ($request->input('user_id') ?: $request->header('X-Session-User-Id', 0));
        $incomingToken = trim((string) ($request->input('session_token') ?: $request->header('X-Session-Token', '')));

        DeviceSessionService::logoutOwnSession($userId, $incomingToken);

        return response()->json([
            'success' => true,
            'code_key' => 'logged_out',
            'message' => 'تم تسجيل الخروج بنجاح.',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
