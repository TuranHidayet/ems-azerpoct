<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class FirebaseService
{
    protected array $credentials;

    public function __construct()
    {
        $this->credentials = json_decode(
            file_get_contents(storage_path('firebase/firebase-admin.json')),
            true
        );
    }

    protected function base64UrlEncode($data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function getAccessToken(): string
    {
        try {
            $header = [
                'alg' => 'RS256',
                'typ' => 'JWT',
            ];

            $now = time();

            $payload = [
                'iss'   => $this->credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/cloud-platform',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600,
            ];

            // URL-safe base64 encoding
            $jwtHeader  = $this->base64UrlEncode(json_encode($header));
            $jwtPayload = $this->base64UrlEncode(json_encode($payload));

            $signatureInput = $jwtHeader . '.' . $jwtPayload;

            openssl_sign(
                $signatureInput,
                $signature,
                $this->credentials['private_key'],
                OPENSSL_ALGO_SHA256
            );

            $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_POSTFIELDS     => http_build_query([
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion'  => $jwt,
                ]),
                CURLOPT_TIMEOUT        => 30,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                Log::error('Firebase OAuth cURL error', ['error' => $error]);
                throw new \Exception("cURL error: {$error}");
            }

            if ($httpCode !== 200) {
                Log::error('Firebase OAuth HTTP error', [
                    'http_code' => $httpCode,
                    'response' => $response
                ]);
                throw new \Exception("OAuth HTTP error: {$httpCode}");
            }

            $responseData = json_decode($response, true);

            if (!isset($responseData['access_token'])) {
                Log::error('Firebase OAuth no access token', ['response' => $response]);
                throw new \Exception('No access token in response');
            }

            Log::info('Firebase access token obtained successfully');

            return $responseData['access_token'];

        } catch (\Exception $e) {
            Log::error('Firebase getAccessToken failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    public function send(
        string $deviceToken,
        string $title,
        string $body,
        int $notificationId
    ) {
        try {
            Log::info('Firebase send started', [
                'fcm_token' => $deviceToken,
                'notification_id' => $notificationId,
            ]);

            $accessToken = $this->getAccessToken();

            $url = 'https://fcm.googleapis.com/v1/projects/' . $this->credentials['project_id'] . '/messages:send';

            $payload = [
                'message' => [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'data' => [
                        'notification_id' => (string) $notificationId,
                    ],
                ],
            ];

            Log::info('Firebase payload prepared', ['payload' => $payload]);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $accessToken,
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_TIMEOUT        => 30,
            ]);

            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                Log::error('Firebase send cURL error', ['error' => $error]);
                return false;
            }

            if ($httpCode !== 200) {
                Log::error('Firebase send HTTP error', [
                    'http_code' => $httpCode,
                    'response' => $result
                ]);
                return false;
            }

            Log::info('Firebase push sent successfully', [
                'fcm_token' => $deviceToken,
                'notification_id' => $notificationId,
                'http_code' => $httpCode,
                'response' => $result,
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Firebase send exception', [
                'notification_id' => $notificationId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
}
