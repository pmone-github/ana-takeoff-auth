<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Database;
use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\MemberCredential;
use TakeoffAuth\WebAuthnService;

/**
 * パスキー再登録：トークン検証 → 新しいパスキーのWebAuthn登録オプションを返す。
 * 入力: { "token": "..." }
 * 旧クレデンシャルは運用者判断で別途失効させる（7節 会員詳細・編集「パスキー再登録のご案内」）。
 */

Http::startSecureSession();
$input = Http::jsonInput();

$token = (string) ($input['token'] ?? '');
if ($token === '') {
    Http::jsonError('トークンが指定されていません');
}

$db = Database::connection();
$stmt = $db->prepare(
    'SELECT * FROM takeoff_member_credential_reissues
     WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()
     LIMIT 1'
);
$stmt->execute(['token_hash' => hash('sha256', $token)]);
$reissue = $stmt->fetch();

if ($reissue === false) {
    Http::jsonError('トークンが無効または期限切れです', 400);
}

$member = new Member();
$memberRow = $member->findById((int) $reissue['member_id']);

if ($memberRow === null) {
    Http::jsonError('会員情報が見つかりません', 404);
}

$memberCredential = new MemberCredential();
$existingIds = array_map(
    static fn (array $c): string => $c['credential_id'],
    $memberCredential->listByMemberId((int) $memberRow['id'])
);

$webAuthn = new WebAuthnService();
$result = $webAuthn->registrationOptions(
    (string) $memberRow['id'],
    $memberRow['email'],
    $memberRow['name'],
    $existingIds
);

$_SESSION['pending_reissue'] = [
    'reissue_id' => $reissue['id'],
    'member_id' => $memberRow['id'],
    'challenge' => base64_encode($result['challenge']),
];

Http::jsonOutput(['publicKey' => $result['args']]);
