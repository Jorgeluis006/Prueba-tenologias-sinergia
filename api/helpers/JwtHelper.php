<?php
class JwtHelper
{
    private string $secret;
    private string $issuer;
    private int $ttl;

    public function __construct(array $config)
    {
        $this->secret = $config['secret'];
        $this->issuer = $config['issuer'];
        $this->ttl = (int)$config['expires_in'];
    }

    public function encode(array $payload): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $now = time();
        $payload = array_merge($payload, [
            'iss' => $this->issuer,
            'iat' => $now,
            'exp' => $now + $this->ttl,
        ]);

        $segments = [
            $this->b64(json_encode($header)),
            $this->b64(json_encode($payload)),
        ];
        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $this->secret, true);
        $segments[] = $this->b64($signature);
        return implode('.', $segments);
    }

    public function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$h64, $p64, $s64] = $parts;
        $signingInput = $h64 . '.' . $p64;
        $signature = $this->urlsafeB64Decode($s64);
        $expected = hash_hmac('sha256', $signingInput, $this->secret, true);
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $payload = json_decode($this->urlsafeB64Decode($p64), true);
        if (!is_array($payload)) {
            return null;
        }
        if (($payload['exp'] ?? 0) < time()) {
            return null;
        }
        return $payload;
    }

    private function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function urlsafeB64Decode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
