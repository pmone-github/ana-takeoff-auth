<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\SessionService;

Http::startSecureSession();

$token = $_COOKIE['takeoff_member_session'] ?? null;
if (is_string($token) && $token !== '') {
    (SessionService::forMember())->destroy($token);
}

setcookie('takeoff_member_session', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);

Http::jsonOutput(['ok' => true]);
