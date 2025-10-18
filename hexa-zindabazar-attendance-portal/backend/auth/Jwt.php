<?php
// Minimal HS256 JWT implementation (no external deps)

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

final class Jwt {
    private static function b64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64url_decode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }

    public static function sign(array $payload, ?int $expiresIn = null): string {
        global $JWT_SECRET, $JWT_EXPIRES_IN;
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $now = time();
        $payload = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + ($expiresIn ?? $JWT_EXPIRES_IN),
        ]);
        $segments = [self::b64url_encode(json_encode($header)), self::b64url_encode(json_encode($payload))];
        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $JWT_SECRET, true);
        $segments[] = self::b64url_encode($signature);
        return implode('.', $segments);
    }

    public static function verify(string $token): array {
        global $JWT_SECRET;
        $parts = explode('.', $token);
        if (count($parts) !== 3) throw new Exception('Invalid token');
        [$headerB64, $payloadB64, $sigB64] = $parts;
        $signature = self::b64url_decode($sigB64);
        $validSig = hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $JWT_SECRET, true);
        if (!hash_equals($validSig, $signature)) throw new Exception('Invalid signature');
        $payload = json_decode(self::b64url_decode($payloadB64), true) ?: [];
        if (($payload['exp'] ?? 0) < time()) throw new Exception('Token expired');
        return $payload;
    }
}
