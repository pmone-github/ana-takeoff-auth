<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * public/配下の各エンドポイント共通のJSON入出力ヘルパー。
 */
final class Http
{
    public static function jsonInput(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return [];
        }

        try {
            return (array) json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            self::jsonError('不正なリクエストです', 400);
        }
    }

    public static function jsonOutput(array|object $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function jsonError(string $message, int $status = 400): never
    {
        self::jsonOutput(['error' => $message], $status);
    }

    /** セッションCookieの属性（HttpOnly/Secure/SameSite）をまとめて設定してからsession_start()する */
    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}
