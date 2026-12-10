<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\SessionService;

Http::startSecureSession();

$token = $_COOKIE['takeoff_member_admin_session'] ?? null;
if (is_string($token) && $token !== '') {
    (SessionService::forAdmin())->destroy($token);
}

setcookie('takeoff_member_admin_session', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);

Http::jsonOutput(['ok' => true]);
