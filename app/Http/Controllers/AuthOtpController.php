<?php

namespace App\Http\Controllers;

use App\Services\AuthOtpService;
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

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'direct_login' => $result['direct_login'] ?? false,
            'message' => $result['message'],
            'masked_email' => $result['masked_email'] ?? null,
            'expires_in' => $result['expires_in'] ?? null,
            'retry_after' => $result['retry_after'] ?? null,
            'session_phone' => $result['session_phone'] ?? null,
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

        return response()->json([
            'success' => $result['success'],
            'code_key' => $result['code_key'],
            'message' => $result['message'],
            'session_phone' => $result['session_phone'] ?? null,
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
}
