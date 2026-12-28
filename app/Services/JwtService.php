<?php

namespace App\Services;

use App\Models\User;

// JSON Web Token (HS256) tanpa package tambahan — dibuat
// mengikuti anatomi di spesifikasi: header.payload.signature,
// signature = HMAC-SHA256 atas header.payload dengan secret.
//
// Header: {"alg": "HS256", "typ": "JWT"}
// Payload: {"iss", "sub" (id user), "name", "email", "iat", "exp"}
//
// Kenapa tanpa package (mis. tymon/jwt-auth)? spesifikasi tidak
// menetapkan package apa pun, dan tanpa package baru tidak
// ada langkah composer tambahan di laptop — cukup
// php artisan migrate --seed lalu php artisan serve.
// Di aplikasi sungguhan, pakai library JWT yang terawat.
class JwtService
{
    // Terbitkan token untuk user yang baru login.
    public function issue(User $user): string
    {
        $now = time();
        $ttl = (int) config('jwt.ttl', 60);

        $header = ['alg' => config('jwt.algo', 'HS256'), 'typ' => 'JWT'];
        $payload = [
            'iss' => config('app.name', 'TriverseStore'),
            'sub' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'iat' => $now,
            'exp' => $now + ($ttl * 60),
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));
        $signature = $this->sign($headerEncoded . '.' . $payloadEncoded);

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
    }

    // Verifikasi token dan kembalikan payload-nya.
    // Melempar JwtException bila format rusak, signature
    // tidak cocok, atau token sudah kedaluwarsa.
    public function decode(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3 || $parts[0] === '' || $parts[1] === '' || $parts[2] === '') {
            throw new JwtException('Format token tidak valid.');
        }

        [$headerEncoded, $payloadEncoded, $signature] = $parts;

        $expected = $this->sign($headerEncoded . '.' . $payloadEncoded);

        if (! hash_equals($expected, $signature)) {
            throw new JwtException('Signature token tidak cocok.');
        }

        $payload = json_decode($this->base64UrlDecode($payloadEncoded), true);

        if (! is_array($payload) || ! isset($payload['sub'], $payload['exp'])) {
            throw new JwtException('Payload token tidak valid.');
        }

        if ($payload['exp'] < time()) {
            throw new JwtException('Token sudah kedaluwarsa.');
        }

        return $payload;
    }

    // HMAC-SHA256 atas "header.payload", dikodekan base64url.
    private function sign(string $data): string
    {
        return $this->base64UrlEncode(
            hash_hmac('sha256', $data, (string) config('jwt.secret'), true)
        );
    }

    // base64url (RFC 4648 §5): ganti +/ dengan -_ dan buang =.
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $padded = strtr($data, '-_', '+/');
        $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);

        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            throw new JwtException('Token bukan base64 yang valid.');
        }

        return $decoded;
    }
}
