<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Database;
use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\MemberCredential;
use TakeoffAuth\SessionService;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$pending = $_SESSION['pending_registration'] ?? null;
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

// 会員レコード作成とパスキー資格情報の保存を1トランザクションにまとめる。
// 片方だけ成功した「孤立レコード」（パスキーの無い会員、登録もログインもできない状態）を防ぐ。
$db = Database::connection();
$db->beginTransaction();

try {
    $member = new Member($db);
    if ($member->isEmailRegistered($pending['email'])) {
        $db->rollBack();
        Http::jsonError('このメールアドレスは既に登録されています', 409);
    }

    $memberId = $member->register($pending['name'], $pending['email'], $pending['company_name']);

    $memberCredential = new MemberCredential($db);
    $memberCredential->create(
        $memberId,
        $credential['credentialId'],
        $credential['publicKey'],
        $credential['signCount'],
        null,
        false,
        null
    );

    $db->commit();
} catch (\Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    Http::jsonError('会員登録に失敗しました。お手数ですがもう一度お試しください', 500);
}

unset($_SESSION['pending_registration']);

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
