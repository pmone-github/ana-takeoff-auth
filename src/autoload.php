<?php

declare(strict_types=1);

/**
 * Composerを使わない簡易オートローダー。
 * "TakeoffAuth\Xxx" を src/Xxx.php に対応付ける。
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'TakeoffAuth\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
