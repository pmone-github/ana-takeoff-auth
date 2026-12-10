<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\MemberCredential;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$email = trim((string) ($input['email'] ?? ''));
if ($email === '') {
    Http::jsonError('メールアドレスを入力してください');
}

$member = new Member();
$row = $member->findByEmail($email);

// 会員が存在しない／停止中でも、ここではエラーにせず「該当クレデンシャルなし」の扱いで
// 空のallowCredentialsを返す（登録有無の列挙を避けるため。本番導入前に実機で要確認）。
$credentialIds = [];
if ($row !== null && $row['status'] === 'active') {
    $memberCredential = new MemberCredential();
    foreach ($memberCredential->listByMemberId((int) $row['id']) as $cred) {
        $credentialIds[] = $cred['credential_id'];
    }
}

$webAuthn = new WebAuthnService();
$result = $webAuthn->authenticationOptions($credentialIds);

$_SESSION['pending_login'] = [
    'email' => $email,
    'challenge' => base64_encode($result['challenge']),
];

Http::jsonOutput(['publicKey' => $result['args']]);
