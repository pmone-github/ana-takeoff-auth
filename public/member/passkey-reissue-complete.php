<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Database;
use TakeoffAuth\Http;
use TakeoffAuth\MemberCredential;
use TakeoffAuth\SessionService;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$pending = $_SESSION['pending_reissue'] ?? null;
if ($pending === null) {
    Http::jsonError('再登録手続きの有効期限が切れました。はじめからやり直してください', 400);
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

$memberId = (int) $pending['member_id'];

$memberCredential = new MemberCredential();
$memberCredential->create(
    $memberId,
    $credential['credentialId']->getBinaryString(),
    $credential['publicKey'],
    $credential['signCount'],
    null,
    false,
    null,
    '再登録'
);

$db = Database::connection();
$stmt = $db->prepare('UPDATE takeoff_member_credential_reissues SET used_at = NOW() WHERE id = :id');
$stmt->execute(['id' => $pending['reissue_id']]);

unset($_SESSION['pending_reissue']);

$session = SessionService::forMember();
$token = $session->create($memberId, $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);

setcookie('takeoff_member_session', $token, [
    'expires' => time() + 60 * 60 * 24,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);

Http::jsonOutput(['ok' => true]);
