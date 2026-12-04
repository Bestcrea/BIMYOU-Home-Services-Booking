<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PushServiceInterface;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Firebase Cloud Messaging (HTTP v1) driver. Needs a Firebase service-account
 * JSON file (config bimyou.push.fcm_credentials) — see docs in .env.example.
 */
class FcmPushService implements PushServiceInterface
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(User $user, string $type, array $payload): void
    {
        $tokens = $user->deviceTokens()->get();

        if ($tokens->isEmpty()) {
            return;
        }

        try {
            $credentials = $this->credentials();
            $accessToken = $this->accessToken($credentials);
        } catch (Throwable $e) {
            Log::warning('push.fcm.auth_failed', ['error' => $e->getMessage()]);

            return;
        }

        [$title, $body] = $this->texts($payload);
        $data = $this->stringData($type, $payload);
        $url = 'https://fcm.googleapis.com/v1/projects/'.$credentials['project_id'].'/messages:send';

        foreach ($tokens as $device) {
            $response = Http::withToken($accessToken)->acceptJson()->timeout(10)->post($url, [
                'message' => [
                    'token' => $device->token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => $data,
                    'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'bimyon_default']],
                ],
            ]);

            if ($response->successful()) {
                $device->forceFill(['last_used_at' => now()])->save();

                continue;
            }

            $status = (string) $response->json('error.status');

            if ($response->status() === 404 || $status === 'NOT_FOUND' || $status === 'UNREGISTERED') {
                DeviceToken::query()->whereKey($device->id)->delete();

                continue;
            }

            Log::warning('push.fcm.send_failed', ['status' => $response->status(), 'error' => $status, 'user_id' => $user->id]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: string}
     */
    public function texts(array $payload): array
    {
        $title = $payload['title'] ?? null;

        if (isset($payload['title_key']) && is_string($payload['title_key']) && str_starts_with($payload['title_key'], 'api.')) {
            $title = __($payload['title_key']);
        }

        $body = $payload['message'] ?? null;

        if (isset($payload['message_key']) && is_string($payload['message_key']) && str_starts_with($payload['message_key'], 'api.')) {
            $body = __($payload['message_key']);
        }

        return [is_string($title) && $title !== '' ? $title : 'BIMYON', is_string($body) ? $body : ''];
    }

    /**
     * FCM data values must all be strings.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function stringData(string $type, array $payload): array
    {
        $data = ['type' => $type];

        foreach ($payload as $key => $value) {
            if (is_scalar($value) && ! in_array($key, ['title', 'message', 'title_key', 'message_key'], true)) {
                $data[(string) $key] = (string) $value;
            }
        }

        return $data;
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}
     */
    private function credentials(): array
    {
        $path = (string) config('bimyou.push.fcm_credentials');

        if ($path === '' || ! is_file($path)) {
            throw new RuntimeException('FCM credentials file not found.');
        }

        $json = json_decode((string) file_get_contents($path), true);

        foreach (['project_id', 'client_email', 'private_key'] as $key) {
            if (! is_array($json) || empty($json[$key])) {
                throw new RuntimeException("FCM credentials: {$key} missing.");
            }
        }

        return [
            'project_id' => (string) $json['project_id'],
            'client_email' => (string) $json['client_email'],
            'private_key' => (string) $json['private_key'],
            'token_uri' => (string) ($json['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string}  $credentials
     */
    private function accessToken(array $credentials): string
    {
        return Cache::remember('push.fcm.access_token', now()->addMinutes(50), function () use ($credentials): string {
            $now = time();
            $header = $this->b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
            $claims = $this->b64(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_THROW_ON_ERROR));

            $signature = '';

            if (! openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Could not sign the FCM JWT.');
            }

            $response = Http::asForm()->timeout(10)->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $header.'.'.$claims.'.'.$this->b64($signature),
            ]);

            $token = $response->json('access_token');

            if (! $response->successful() || ! is_string($token)) {
                throw new RuntimeException('FCM token request failed: '.$response->status());
            }

            return $token;
        });
    }

    private function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
