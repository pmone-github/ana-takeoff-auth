<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * フェーズ1限定：STG（WordPress・ASY環境）との連携用の署名付きトークン発行・検証。
 *
 * 外部ライブラリ（Composer）に依存せず、PHP標準のopenssl関数のみで実装している。
 * ASY側のAPサーバーに追加のパッケージ導入を求めない、署名検証のみのローカル処理にするため。
 *
 * フェーズ2（ASY環境への移設・WordPressとの同一ドメイン化）後は、
 * このクラスとpublic/配下の橋渡しエンドポイントは丸ごと不要になる想定。
 */
final class JwtService
{
    public function __construct(
        private string $privateKeyPath,
        private string $publicKeyPath,
    ) {
    }

    public function issue(array $claims, int $ttlSeconds = 300): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $payload = $claims + [
            'iat' => time(),
            'exp' => time() + $ttlSeconds,
        ];

        $segments = [
            self::base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)),
            self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $privateKey = openssl_pkey_get_private('file://' . $this->privateKeyPath);

        if ($privateKey === false) {
            throw new \RuntimeException('JWT秘密鍵の読み込みに失敗しました: ' . $this->privateKeyPath);
        }

        openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    /**
     * 署名・有効期限を検証し、問題なければペイロードを返す。不正・期限切れならnull。
     */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $signingInput = $headerB64 . '.' . $payloadB64;
        $signature = self::base64UrlDecode($signatureB64);

        $publicKey = openssl_pkey_get_public('file://' . $this->publicKeyPath);

        if ($publicKey === false) {
            return null;
        }

        if (openssl_verify($signingInput, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($payloadB64), true, flags: JSON_THROW_ON_ERROR);

        if (($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        $padded = $remainder > 0 ? str_pad($data, strlen($data) + (4 - $remainder), '=') : $data;

        return (string) base64_decode(strtr($padded, '-_', '+/'));
    }
}
