<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Log;



class FirebaseNotificationService
{
    /**
     * Send a push notification via FCM
     *
     * @param string $token     The target device FCM token
     * @param string $title     Notification title
     * @param string $body      Notification body
     * @param string|null $postId Optional custom data
     * @param string|null $status Optional custom data
     * @param string $sound     Notification sound (default: 'default')
     * @param int $badge        iOS badge count (default: 1)
     * @return mixed
     */
    public function sendNotification(
        $token,
        $title,
        $body,
        $postId = null,
        $status = null,
        $sound = 'default',
        $badge = 1
    ) {
        $serverKey = config('firebase.server_key');
        $url = 'https://fcm.googleapis.com/fcm/send';

        $notification = [
            'title' => $title,
            'body' => $body,
            'sound' => $sound,
            'badge' => $badge,
        ];

        $data = [
            'postId' => $postId,
            'status' => $status,
        ];

        $payload = [
            'to' => $token,
            'notification' => $notification, // This makes it visible on iOS
            'data' => $data,                 // Optional payload data
            'priority' => 'high',
        ];

        $headers = [
            'Authorization: key=' . $serverKey,
            'Content-Type: application/json',
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $response = curl_exec($ch);

        if ($response === false) {
            Log::error('FCM Send Error: ' . curl_error($ch));
        } else {
            Log::info('FCM Send Success: ' . $response);
        }

        curl_close($ch);

        return $response;
    }
}
/*
class FirebaseNotificationService
{
    protected $projectId = 'maraqed-7ca0f'; // e.g., wiselookfinal

    public function sendNotification($deviceToken, $title, $body, $postId, $status)
    {
        $message = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'title' => $postId,
                    'status' => $status,
                    'body' => $body,
                ],
            ],
        ];

        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $message);

        return $response->json();
    }

    private function getAccessToken()
    {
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

        return $response->json()['access_token'];
    }
}
    */


