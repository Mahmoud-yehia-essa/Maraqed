<?php


namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Firebase\JWT\JWT;


class FirebaseNotificationService
{
    protected $projectId = 'maraqed-7ca0f'; // e.g., wiselookfinal
    protected $accessToken = null;

    public function sendNotification($deviceToken, $title, $body, $postId, $status, $getNotificationsByUserCount = 1)
    {
        $badgeCount = max(1, (int) $getNotificationsByUserCount);

        $message = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => (string) $title,
                    'body'  => (string) $body,
                ],
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'title' => (string) $postId,
                    'status' => (string) $status,
                    'body' => (string) $body,
                    'badge' => (string) $badgeCount,
                ],
                'apns' => [
                    'headers' => [
                        'apns-push-type' => 'alert',
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => (string) $title,
                                'body' => (string) $body,
                            ],
                            'sound' => 'default',
                            'badge' => $badgeCount,
                        ],
                    ],
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => 'high_importance_channel', // ✔️ Must match Flutter
                        'default_sound' => true,
                        'default_vibrate_timings' => true,
                        'notification_priority' => 'PRIORITY_MAX',
                        'visibility' => 'PUBLIC',
                        'notification_count' => $badgeCount,
                    ],
                ],
            ],
        ];

        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $message);

        if (!$response->successful()) {
            Log::warning('FCM sendNotification failed', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
        }

        return $response->json();
    }

    private function getAccessToken()
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        $jsonKey = Storage::path('firebase/firebase-credentials.json');

        $credentials = json_decode(file_get_contents($jsonKey), true);

        $jwt = new \Firebase\JWT\JWT;
        $now = time();
        $expires = $now + 3600;

        $payload = [
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $expires,
        ];

        $privateKey = $credentials['private_key'];

        $jwtAssertion = $jwt::encode($payload, $privateKey, 'RS256');

        $response = Http::asForm()->post($credentials['token_uri'], [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwtAssertion,
        ]);

        $this->accessToken = $response->json()['access_token'];

        return $this->accessToken;
    }
}

