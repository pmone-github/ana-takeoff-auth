<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$name = trim((string) ($input['name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$companyName = trim((string) ($input['company_name'] ?? '')) ?: null;
$agreedToTerms = (bool) ($input['agreed_to_terms'] ?? false);

if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Http::jsonError('名前とメールアドレス（正しい形式）を入力してください');
}
if (!$agreedToTerms) {
    Http::jsonError('利用規約への同意が必要です');
}

$member = new Member();
if ($member->isEmailRegistered($email)) {
    // 2026-10-16の方針どおり列挙攻撃対策はせず明示エラーとする（スコープ外。11節で要再確認）
    Http::jsonError('このメールアドレスは既に登録されています', 409);
}

// 本登録はパスキー検証成功後（register-verify.php）に行う。
// それまでの入力内容は会員登録用の仮データとしてサーバー側セッションにのみ保持する（DBには書かない）。
$pendingUserId = bin2hex(random_bytes(16));
$_SESSION['pending_registration'] = [
    'pending_user_id' => $pendingUserId,
    'name' => $name,
    'email' => $email,
    'company_name' => $companyName,
];

$webAuthn = new WebAuthnService();
$result = $webAuthn->registrationOptions($pendingUserId, $email, $name);
$_SESSION['pending_registration']['challenge'] = base64_encode($result['challenge']);

Http::jsonOutput(['publicKey' => $result['args']]);
