<?php

if (!function_exists('base64url_encode')) {
    function base64url_encode(string $value): string {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

if (!function_exists('base64url_decode')) {
    function base64url_decode(string $value) {
        $value = strtr($value, '-_', '+/');
        $padding = strlen($value) % 4;

        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        return base64_decode($value, true);
    }
}

if (!function_exists('password_reset_secret')) {
    function password_reset_secret(): string {
        if (defined('SECURITY_HASH') && SECURITY_HASH) {
            return (string) SECURITY_HASH;
        }

        return 'password-reset-secret';
    }
}

if (!function_exists('build_password_reset_token')) {
    function build_password_reset_token(int $idUsuario, string $email, int $ttlSeconds = 7200): string {
        $idUsuario = (int) $idUsuario;
        $email = strtolower(trim($email));

        if ($idUsuario <= 0 || $email === '') {
            return '';
        }

        $payload = [
            'id'    => $idUsuario,
            'email' => $email,
            'iat'   => time(),
            'exp'   => time() + max(300, (int) $ttlSeconds),
            'nonce' => bin2hex(random_bytes(16)),
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payloadJson === false) {
            return '';
        }

        $payloadEncoded = base64url_encode($payloadJson);
        $signature = hash_hmac('sha256', $payloadEncoded, password_reset_secret());

        return base64url_encode(json_encode([
            'p' => $payloadEncoded,
            's' => $signature,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}

if (!function_exists('parse_password_reset_token')) {
    function parse_password_reset_token(string $token) {
        $token = trim($token);

        if ($token === '') {
            return false;
        }

        $payloadEncoded = '';
        $signature = '';

        $decodedToken = base64url_decode($token);
        if ($decodedToken !== false) {
            $decodedData = json_decode($decodedToken, true);
            if (is_array($decodedData) && !empty($decodedData['p']) && !empty($decodedData['s'])) {
                $payloadEncoded = (string) $decodedData['p'];
                $signature = (string) $decodedData['s'];
            }
        }

        if ($payloadEncoded === '' || $signature === '') {
            $parts = explode('.', $token, 2);
            if (count($parts) !== 2) {
                return false;
            }

            [$payloadEncoded, $signature] = $parts;
        }

        $payloadJson = base64url_decode($payloadEncoded);
        if ($payloadJson === false) {
            return false;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return false;
        }

        $idUsuario = (int) ($payload['id'] ?? 0);
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $exp = (int) ($payload['exp'] ?? 0);

        if ($idUsuario <= 0 || $email === '' || $exp <= 0 || time() > $exp) {
            return false;
        }

        return [
            'payloadEncoded' => $payloadEncoded,
            'signature'      => $signature,
            'payload'        => $payload,
        ];
    }
}

if (!function_exists('validate_password_reset_token')) {
    function validate_password_reset_token(string $token) {
        $parsed = parse_password_reset_token($token);
        if ($parsed === false) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $parsed['payloadEncoded'], password_reset_secret());
        if (!hash_equals($expectedSignature, (string) $parsed['signature'])) {
            return false;
        }

        return $parsed['payload'];
    }
}