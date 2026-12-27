<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class FirebaseNotificationService
{
    protected string $projectId = 'maraqed-7ca0f';

    protected const ACCESS_TOKEN_CACHE_KEY = 'maraqed_fcm_oauth_access_token';
    protected const ACCESS_TOKEN_TTL_SECONDS = 3000; // 50 minutes (Google tokens expire in 60 min)

    private static ?string $memoryAccessToken = null;
    private static int $memoryAccessTokenExpiresAt = 0;

    protected function endpointUrl(): string
    {
        return "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
    }

    protected function buildMessage(
        string $deviceToken,
        string $title,
        string $body,
        string $postId,
        string $status,
        int $badgeCount
    ): array {
        $safeBadge = max(1, $badgeCount);
        $titleStr = (string) $title;
        $bodyStr = trim((string) $body);

        $notificationPayload = ['title' => $titleStr];
        $apnsAlert = ['title' => $titleStr];

        if ($bodyStr !== '') {
            $notificationPayload['body'] = $bodyStr;
            $apnsAlert['body'] = $bodyStr;
        }

        return [
            'message' => [
                'token' => $deviceToken,
                'notification' => $notificationPayload,
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'title' => (string) $postId,
                    'status' => (string) $status,
                    'body' => $bodyStr,
                    'badge' => (string) $safeBadge,
                ],
                'apns' => [
                    'headers' => [
                        'apns-push-type' => 'alert',
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'alert' => $apnsAlert,
                            'sound' => 'default',
                            'badge' => $safeBadge,
                        ],
                    ],
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => 'high_importance_channel', // Must match Flutter
                        'default_sound' => true,
                        'default_vibrate_timings' => true,
                        'notification_priority' => 'PRIORITY_MAX',
                        'visibility' => 'PUBLIC',
                        'notification_count' => $safeBadge,
                    ],
                ],
            ],
        ];
    }

    public function sendNotification($deviceToken, $title, $body, $postId, $status, $getNotificationsByUserCount = 1)
    {
        $message = $this->buildMessage(
            (string) $deviceToken,
            (string) $title,
            (string) $body,
            (string) $postId,
            (string) $status,
            (int) $getNotificationsByUserCount
        );

        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->connectTimeout(10)
            ->post($this->endpointUrl(), $message);

        if ($response->status() === 401 && $this->extractFcmErrorCode($response) === 'UNAUTHENTICATED') {
            $accessToken = $this->getAccessToken(true);
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->connectTimeout(10)
                ->post($this->endpointUrl(), $message);
        }

        if (! $response->successful()) {
            $errorCode = $this->extractFcmErrorCode($response);
            if (! in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                try {
                    Log::warning('FCM sendNotification failed', [
                        'token_prefix' => substr((string) $deviceToken, 0, 20),
                        'status' => $response->status(),
                        'error_code' => $errorCode,
                        'body' => $response->json() ?? $response->body(),
                    ]);
                } catch (Throwable) {
                }
            }
        }

        return $response->json();
    }

    /**
     * Dispatch an immediate high-priority security push instructing the previous device
     * to terminate its local session right away when a new device logs in (or admin revokes session).
     */
    public function sendForceLogoutPush(string $deviceToken, int $userId, string $bodyMessage, string $reason = 'session_replaced'): void
    {
        $cleanToken = trim($deviceToken);
        if ($cleanToken === '' || in_array(strtolower($cleanToken), ['non', 'null'], true)) {
            return;
        }

        $titleStr = 'تنبيه أمان الحساب';
        $bodyStr = trim($bodyMessage) !== ''
            ? trim($bodyMessage)
            : 'تم تسجيل الدخول إلى حسابك من جهاز آخر، تم إنهاء الجلسة الحالية تلقائياً.';

        $payload = [
            'message' => [
                'token' => $cleanToken,
                'notification' => [
                    'title' => $titleStr,
                    'body' => $bodyStr,
                ],
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'action' => 'force_logout',
                    'title' => 'force_logout',
                    'status' => $reason,
                    'target_user_id' => (string) $userId,
                    'body' => $bodyStr,
                ],
                'apns' => [
                    'headers' => [
                        'apns-push-type' => 'alert',
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $titleStr,
                                'body' => $bodyStr,
                            ],
                            'sound' => 'default',
                            'content-available' => 1,
                        ],
                    ],
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => 'high_importance_channel',
                        'default_sound' => true,
                        'notification_priority' => 'PRIORITY_MAX',
                        'visibility' => 'PUBLIC',
                    ],
                ],
            ],
        ];

        try {
            $accessToken = $this->getAccessToken();
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->connectTimeout(5)
                ->post($this->endpointUrl(), $payload);

            if ($response->status() === 401 && $this->extractFcmErrorCode($response) === 'UNAUTHENTICATED') {
                $accessToken = $this->getAccessToken(true);
                Http::withToken($accessToken)
                    ->timeout(8)
                    ->connectTimeout(5)
                    ->post($this->endpointUrl(), $payload);
            }
        } catch (Throwable $e) {
            Log::info('Force-logout FCM push could not be delivered (device offline or token expired)', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send a batch of notifications concurrently using HTTP pool and a single cached OAuth token.
     *
     * @param  array<int, array{token: string, badge: int}>  $items
     * @return array{sent: int, unregistered: int, failed: int}
     */
    public function sendBatch(array $items, string $title, string $body, string $postId, string $status): array
    {
        if (empty($items)) {
            return ['sent' => 0, 'unregistered' => 0, 'failed' => 0];
        }

        $items = array_values($items);
        $accessToken = $this->getAccessToken();
        $responses = $this->dispatchPool($items, $accessToken, $title, $body, $postId, $status);

        $firstResponse = $responses['0'] ?? null;
        if (
            $firstResponse instanceof Response
            && $firstResponse->status() === 401
            && $this->extractFcmErrorCode($firstResponse) === 'UNAUTHENTICATED'
        ) {
            $accessToken = $this->getAccessToken(true);
            $responses = $this->dispatchPool($items, $accessToken, $title, $body, $postId, $status);
        }

        $sent = 0;
        $unregistered = 0;
        $failed = 0;
        $sampleErrors = [];

        foreach ($items as $index => $item) {
            $response = $responses[(string) $index] ?? null;

            if ($response instanceof Throwable) {
                $failed++;
                if (count($sampleErrors) < 5) {
                    $sampleErrors[] = [
                        'token_prefix' => substr((string) $item['token'], 0, 20),
                        'exception' => $response->getMessage(),
                    ];
                }
                continue;
            }

            if ($response instanceof Response && $response->successful()) {
                $sent++;
                continue;
            }

            $httpStatus = $response instanceof Response ? $response->status() : 0;
            $errorCode = $response instanceof Response ? $this->extractFcmErrorCode($response) : 'NO_RESPONSE';

            if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                $unregistered++;
            } else {
                $failed++;
                if (count($sampleErrors) < 5) {
                    $sampleErrors[] = [
                        'token_prefix' => substr((string) $item['token'], 0, 20),
                        'http_status' => $httpStatus,
                        'error_code' => $errorCode,
                        'body' => $response instanceof Response ? substr($response->body(), 0, 300) : null,
                    ];
                }
            }
        }

        if ($failed > 0) {
            try {
                Log::warning('FCM batch completed with errors', [
                    'batch_size' => count($items),
                    'sent' => $sent,
                    'unregistered' => $unregistered,
                    'failed' => $failed,
                    'sample_errors' => $sampleErrors,
                ]);
            } catch (Throwable) {
            }
        }

        return [
            'sent' => $sent,
            'unregistered' => $unregistered,
            'failed' => $failed,
        ];
    }

    protected function dispatchPool(
        array $items,
        string $accessToken,
        string $title,
        string $body,
        string $postId,
        string $status
    ): array {
        $url = $this->endpointUrl();

        return Http::pool(function (Pool $pool) use ($items, $url, $accessToken, $title, $body, $postId, $status) {
            $requests = [];

            foreach ($items as $index => $item) {
                $message = $this->buildMessage(
                    (string) $item['token'],
                    $title,
                    $body,
                    $postId,
                    $status,
                    (int) ($item['badge'] ?? 1)
                );

                $requests[] = $pool->as((string) $index)
                    ->withToken($accessToken)
                    ->timeout(20)
                    ->connectTimeout(10)
                    ->post($url, $message);
            }

            return $requests;
        });
    }

    protected function extractFcmErrorCode(Response $response): string
    {
        $json = $response->json();

        if (is_array($json)) {
            $details = $json['error']['details'] ?? [];
            if (is_array($details)) {
                foreach ($details as $detail) {
                    if (! empty($detail['errorCode'])) {
                        return (string) $detail['errorCode'];
                    }
                }
            }

            if (! empty($json['error']['status'])) {
                return (string) $json['error']['status'];
            }
        }

        return 'HTTP_' . $response->status();
    }

    public function getAccessToken(bool $forceRefresh = false): string
    {
        $now = time();

        if (! $forceRefresh && self::$memoryAccessToken !== null && $now < self::$memoryAccessTokenExpiresAt) {
            return self::$memoryAccessToken;
        }

        if (! $forceRefresh) {
            try {
                $cached = Cache::get(self::ACCESS_TOKEN_CACHE_KEY);
                if (is_string($cached) && $cached !== '') {
                    self::$memoryAccessToken = $cached;
                    self::$memoryAccessTokenExpiresAt = $now + 300;
                    return $cached;
                }
            } catch (Throwable) {
            }
        }

        $jsonKey = Storage::path('firebase/firebase-credentials.json');
        if (! is_readable($jsonKey)) {
            throw new RuntimeException("Firebase credentials file is missing or unreadable: {$jsonKey}");
        }

        $credentials = json_decode(file_get_contents($jsonKey), true);
        if (! is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key']) || empty($credentials['token_uri'])) {
            throw new RuntimeException('Firebase credentials JSON is invalid or missing required keys.');
        }

        $expires = $now + 3600;

        $payload = [
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $expires,
        ];

        $jwtAssertion = JWT::encode($payload, $credentials['private_key'], 'RS256');

        $response = Http::asForm()
            ->timeout(15)
            ->connectTimeout(10)
            ->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwtAssertion,
            ]);

        $data = $response->json();
        if (! $response->successful() || empty($data['access_token'])) {
            throw new RuntimeException(
                'Failed to obtain Firebase OAuth access token (HTTP ' . $response->status() . '): ' . $response->body()
            );
        }

        $token = (string) $data['access_token'];
        self::$memoryAccessToken = $token;
        self::$memoryAccessTokenExpiresAt = $now + self::ACCESS_TOKEN_TTL_SECONDS;

        try {
            Cache::put(self::ACCESS_TOKEN_CACHE_KEY, $token, self::ACCESS_TOKEN_TTL_SECONDS);
        } catch (Throwable) {
        }

        return $token;
    }
}


