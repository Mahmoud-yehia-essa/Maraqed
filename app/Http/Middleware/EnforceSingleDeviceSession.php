<?php

namespace App\Http\Middleware;

use App\Services\DeviceSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSingleDeviceSession
{
    public function handle(Request $request, Closure $next): Response
    {
        // Always exempt authentication, registration, splash version check, and session management endpoints
        if (
            $request->is(
                'api/auth/*',
                'api/login/email',
                'api/register',
                'api/upload-image',
                'api/setting/app/*'
            )
        ) {
            return $next($request);
        }

        $headerUserId = (int) $request->header('X-Session-User-Id', 0);
        $headerToken = trim((string) $request->header('X-Session-Token', ''));

        if ($headerUserId > 0) {
            $check = DeviceSessionService::validateOrBootstrapSession($headerUserId, $headerToken, $request, false);
            if (!$check['valid']) {
                return response()->json([
                    'success' => false,
                    'code_key' => $check['code_key'],
                    'message' => $check['message'],
                ], 401, [], JSON_UNESCAPED_UNICODE);
            }

            return $next($request);
        }

        // Protect user-specific endpoints (e.g. background FCM token sync) if an active session already exists
        if (
            $request->is(
                'api/update/token',
                'api/edit/user',
                'api/delete/user',
                'api/get/notification',
                'api/update/notification/userView'
            )
        ) {
            $targetUserId = (int) ($request->input('user_id') ?: $request->input('id') ?: $request->input('delet_user_id', 0));
            if ($targetUserId > 0) {
                $check = DeviceSessionService::validateOrBootstrapSession($targetUserId, $headerToken, $request, false);
                if (!$check['valid']) {
                    return response()->json([
                        'success' => false,
                        'code_key' => $check['code_key'],
                        'message' => $check['message'],
                    ], 401, [], JSON_UNESCAPED_UNICODE);
                }
            }
        }

        return $next($request);
    }
}
