<?php
/**
 * JWT Token Helper
 * JSON Web Token generation and verification
 */

class JWT {
    /**
     * Generate JWT token
     */
    public static function generate($payload, $expiration = null) {
        if ($expiration === null) {
            $expiration = time() + JWT_EXPIRATION;
        }

        $header = json_encode([
            'alg' => JWT_ALGORITHM,
            'typ' => 'JWT'
        ]);

        $payload['iat'] = time();
        $payload['exp'] = $expiration;
        $payloadJson = json_encode($payload);

        $headerEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $payloadEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payloadJson));

        $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, JWT_SECRET, true);
        $signatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
    }

    /**
     * Verify JWT token
     */
    public static function verify($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        $header = $parts[0];
        $payload = $parts[1];
        $signature = $parts[2];

        $expectedSignature = hash_hmac('sha256', $header . "." . $payload, JWT_SECRET, true);
        $expectedSignatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($expectedSignature));

        if (!hash_equals($signature, $expectedSignatureEncoded)) {
            return false;
        }

        $payloadDecoded = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $payload)), true);

        if (!$payloadDecoded || !isset($payloadDecoded['exp'])) {
            return false;
        }

        if ($payloadDecoded['exp'] < time()) {
            return false;
        }

        return $payloadDecoded;
    }

    /**
     * Get user ID from token
     */
    public static function getUserId($token) {
        $payload = self::verify($token);
        return $payload ? $payload['id'] : false;
    }

    /**
     * Get token from Authorization header
     */
    public static function getTokenFromHeader() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}