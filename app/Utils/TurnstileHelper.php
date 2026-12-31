<?php

namespace App\Utils;

use App\System;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class TurnstileHelper
{
    public const CACHE_KEY = 'system_cloudflare_turnstile_settings';

    /**
     * Load Turnstile settings from the system table (cached).
     */
    public static function getSettings(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 300, function () {
                $rows = System::whereIn('key', [
                    'enable_cloudflare_turnstile',
                    'cloudflare_turnstile_site_key',
                    'cloudflare_turnstile_secret_key',
                ])->pluck('value', 'key');

                $enabled = ! empty($rows['enable_cloudflare_turnstile']) && (string) $rows['enable_cloudflare_turnstile'] === '1';
                $siteKey = trim((string) ($rows['cloudflare_turnstile_site_key'] ?? ''));
                $rawSecret = trim((string) ($rows['cloudflare_turnstile_secret_key'] ?? ''));
                $secretKey = self::decryptSecret($rawSecret);

                return [
                    'enabled' => $enabled,
                    'site_key' => $siteKey,
                    'secret_key' => $secretKey,
                    'has_secret' => $secretKey !== '',
                ];
            });
        } catch (\Throwable $e) {
            return [
                'enabled' => false,
                'site_key' => '',
                'secret_key' => '',
                'has_secret' => false,
            ];
        }
    }

    /**
     * Clear cached Turnstile settings after Superadmin updates them.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Turnstile is active only when enabled AND both Site Key and Secret Key are configured.
     * Prevents accidental admin lockout if toggle is checked before entering keys.
     */
    public static function isEnabled(): bool
    {
        $settings = self::getSettings();

        return $settings['enabled'] && $settings['site_key'] !== '' && $settings['secret_key'] !== '';
    }

    public static function getSiteKey(): string
    {
        return self::getSettings()['site_key'];
    }

    public static function getSecretKey(): string
    {
        return self::getSettings()['secret_key'];
    }

    public static function hasSecretKey(): bool
    {
        return self::getSettings()['has_secret'];
    }

    /**
     * Encrypt Secret Key before saving to the system table.
     */
    public static function encryptSecret(string $plainSecret): string
    {
        $plainSecret = trim($plainSecret);
        if ($plainSecret === '') {
            return '';
        }

        return 'enc:' . Crypt::encryptString($plainSecret);
    }

    /**
     * Decrypt Secret Key (supports legacy plaintext values gracefully).
     */
    protected static function decryptSecret(string $stored): string
    {
        if ($stored === '') {
            return '';
        }

        if (strpos($stored, 'enc:') === 0) {
            try {
                return trim(Crypt::decryptString(substr($stored, 4)));
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $stored;
    }

    /**
     * Verify a Cloudflare Turnstile response token server-side.
     */
    public static function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (! self::isEnabled()) {
            return true;
        }

        $token = trim((string) $token);
        if ($token === '') {
            return false;
        }

        $secret = self::getSecretKey();
        if ($secret === '') {
            return false;
        }

        try {
            $payload = [
                'secret' => $secret,
                'response' => $token,
            ];
            if (! empty($remoteIp)) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', $payload);

            if (! $response->successful()) {
                return false;
            }

            $data = $response->json();

            return is_array($data) && ! empty($data['success']);
        } catch (\Throwable $e) {
            \Log::warning('Cloudflare Turnstile verification error: ' . $e->getMessage());

            return false;
        }
    }
}
