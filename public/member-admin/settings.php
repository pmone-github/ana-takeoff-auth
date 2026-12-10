<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\AdminAuth;
use TakeoffAuth\Http;
use TakeoffAuth\Settings;

/**
 * 運用設定（takeoff_settings）の閲覧・変更。
 * 2026-12-11：OTP関連設定は廃止済みのため、現時点では既定のキーを持たない。
 * 今後、異常検知の閾値等（8-1節）をここで運用者が変更できるようにする想定（11節未決事項8）。
 */

Http::startSecureSession();
AdminAuth::requireLogin();

$settings = new Settings();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $key = (string) ($_GET['key'] ?? '');
    if ($key === '') {
        Http::jsonError('keyを指定してください');
    }
    Http::jsonOutput(['key' => $key, 'value' => $settings->get($key)]);
}

$input = Http::jsonInput();
$key = (string) ($input['key'] ?? '');
$value = (string) ($input['value'] ?? '');

if ($key === '') {
    Http::jsonError('keyを指定してください');
}

$settings->set($key, $value);
Http::jsonOutput(['ok' => true]);
