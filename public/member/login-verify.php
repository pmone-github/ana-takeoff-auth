<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\MemberCredential;
use TakeoffAuth\SessionService;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$pending = $_SESSION['pending_login'] ?? null;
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

$memberCredential = new MemberCredential();
$credentialRow = $memberCredential->findByCredentialId($credentialIdRaw);

if ($credentialRow === null) {
    Http::jsonError('認証に失敗しました', 401);
}

$member = new Member();
$memberRow = $member->findById((int) $credentialRow['member_id']);

if ($memberRow === null || $memberRow['status'] !== 'active') {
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

$memberCredential->updateAfterUse((int) $credentialRow['id'], $newSignCount);
$member->touchLastLogin((int) $memberRow['id']);
unset($_SESSION['pending_login']);

// セッション固定化対策：ログイン成功時に新規トークンを発行する
$session = SessionService::forMember();
$token = $session->create((int) $memberRow['id'], $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);

setcookie('takeoff_member_session', $token, [
    'expires' => time() + 60 * 60 * 24,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);

Http::jsonOutput(['ok' => true]);
