<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\MemberAdmin;
use TakeoffAuth\MemberAdminCredential;
use TakeoffAuth\SessionService;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$pending = $_SESSION['pending_admin_login'] ?? null;
if ($pending === null) {
    Http::jsonError('ログイン手続きの有効期限が切れました。はじめからやり直してください', 400);
}

$credentialIdRaw = base64_decode((string) ($input['credentialId'] ?? ''), true);
$clientDataJSON = base64_decode((string) ($input['clientDataJSON'] ?? ''), true);
$authenticatorData = base64_decode((string) ($input['authenticatorData'] ?? ''), true);
$signature = base64_decode((string) ($input['signature'] ?? ''), true);

if ($credentialIdRaw === false || $clientDataJSON === false || $authenticatorData === false || $signature === false) {
    Http::jsonError('不正なリクエストです');
}

$adminCredential = new MemberAdminCredential();
$credentialRow = $adminCredential->findByCredentialId($credentialIdRaw);

if ($credentialRow === null) {
    Http::jsonError('認証に失敗しました', 401);
}

$memberAdmin = new MemberAdmin();
$adminRow = $memberAdmin->findById((int) $credentialRow['admin_id']);

if ($adminRow === null || $adminRow['status'] !== 'active') {
    Http::jsonError('認証に失敗しました', 401);
}

$webAuthn = new WebAuthnService();

try {
    $newSignCount = $webAuthn->verifyAuthentication(
        $clientDataJSON,
        $authenticatorData,
        $signature,
        $credentialRow['public_key'],
        base64_decode((string) $pending['challenge']),
        (int) $credentialRow['sign_count']
    );
} catch (\Throwable $e) {
    Http::jsonError('認証に失敗しました: ' . $e->getMessage(), 401);
}

$adminCredential->updateAfterUse((int) $credentialRow['id'], $newSignCount);
$memberAdmin->touchLastLogin((int) $adminRow['id']);
unset($_SESSION['pending_admin_login']);

$session = SessionService::forAdmin();
$token = $session->create((int) $adminRow['id'], $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);

setcookie('takeoff_member_admin_session', $token, [
    'expires' => time() + 60 * 60 * 8, // 運用者セッションは一般会員より短め（8時間）
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);

Http::jsonOutput(['ok' => true]);
