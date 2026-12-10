<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\MemberAdminCredential;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$pending = $_SESSION['pending_admin_registration'] ?? null;
if ($pending === null) {
    Http::jsonError('登録手続きの有効期限が切れました。はじめからやり直してください', 400);
}

$clientDataJSON = base64_decode((string) ($input['clientDataJSON'] ?? ''), true);
$attestationObject = base64_decode((string) ($input['attestationObject'] ?? ''), true);

if ($clientDataJSON === false || $attestationObject === false) {
    Http::jsonError('不正なリクエストです');
}

$webAuthn = new WebAuthnService();

try {
    $credential = $webAuthn->verifyRegistration(
        $clientDataJSON,
        $attestationObject,
        base64_decode((string) $pending['challenge'])
    );
} catch (\Throwable $e) {
    Http::jsonError('パスキーの登録に失敗しました: ' . $e->getMessage(), 400);
}

$adminCredential = new MemberAdminCredential();
$adminCredential->create(
    (int) $pending['admin_id'],
    $credential['credentialId']->getBinaryString(),
    $credential['publicKey'],
    $credential['signCount'],
    null,
    false,
    null
);

unset($_SESSION['pending_admin_registration']);

Http::jsonOutput(['ok' => true]);
