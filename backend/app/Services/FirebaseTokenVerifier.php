<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class FirebaseTokenVerifier
{
    /**
     * Verify a Firebase ID Token and return the decoded claims payload.
     *
     * @param string $token
     * @param string $projectId
     * @return array
     * @throws \Exception
     */
    public static function verify(string $token, string $projectId): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \Exception('Format token tidak valid.');
        }

        list($headerB64, $payloadB64, $sigB64) = $parts;

        $header = json_decode(self::base64UrlDecode($headerB64), true);
        $payload = json_decode(self::base64UrlDecode($payloadB64), true);

        if (!$header || !$payload) {
            throw new \Exception('Gagal mendecode token.');
        }

        // 1. Verify claims
        if (($payload['iss'] ?? '') !== "https://securetoken.google.com/{$projectId}") {
            throw new \Exception('Issuer token tidak valid.');
        }

        if (($payload['aud'] ?? '') !== $projectId) {
            throw new \Exception('Audience token tidak valid.');
        }

        if (($payload['exp'] ?? 0) < time()) {
            throw new \Exception('Token telah kedaluwarsa.');
        }

        // 2. Get verification key id (kid)
        $kid = $header['kid'] ?? null;
        if (!$kid) {
            throw new \Exception('Kunci verifikasi (kid) tidak ditemukan di header token.');
        }

        // 3. Fetch Google's public certificates (cached for 1 hour to optimize performance)
        $publicKeys = Cache::remember('firebase_public_keys', 3600, function () {
            try {
                $response = Http::get('https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com');
                return $response->json();
            } catch (\Exception $e) {
                throw new \Exception('Gagal mengambil kunci verifikasi dari Google: ' . $e->getMessage());
            }
        });

        if (!isset($publicKeys[$kid])) {
            throw new \Exception('Kunci verifikasi tidak cocok dengan kid: ' . $kid);
        }

        $certificate = $publicKeys[$kid];

        // 4. Verify signature using PHP OpenSSL
        $data = "$headerB64.$payloadB64";
        $signature = self::base64UrlDecode($sigB64);

        $result = openssl_verify($data, $signature, $certificate, OPENSSL_ALGO_SHA256);

        if ($result !== 1) {
            throw new \Exception('Verifikasi tanda tangan token gagal.');
        }

        return $payload;
    }

    /**
     * Helper to decode Base64Url string.
     */
    private static function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $input .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($input, '-_', '+/')) ?: '';
    }
}
