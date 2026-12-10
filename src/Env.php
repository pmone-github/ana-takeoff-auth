<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * Dockerを使わないEC2直接構成向けの簡易.envローダー。
 * 本番・STG移植後はApacheのSetEnv等に置き換える想定だが、
 * PMOne AWS環境・ローカル開発ではこの.envファイルで統一する。
 */
final class Env
{
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded || !is_file($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");

            if (getenv($key) === false) {
                putenv("{$key}={$value}");
            }
        }

        self::$loaded = true;
    }
}
