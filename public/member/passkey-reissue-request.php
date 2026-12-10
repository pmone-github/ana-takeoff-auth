<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Database;
use TakeoffAuth\Http;
use TakeoffAuth\Member;

/**
 * パスキー再登録の申請（旧パスワードリセット申請に相当）。
 * デバイス紛失・機種変更でパスキーが使えなくなった会員向け。5-4節参照。
 */

Http::startSecureSession();
$input = Http::jsonInput();

$email = trim((string) ($input['email'] ?? ''));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Http::jsonError('メールアドレスを入力してください');
}

$member = new Member();
$row = $member->findByEmail($email);

// 登録有無を応答に出さない（列挙攻撃対策）。該当会員がいる場合のみ実際にトークンを発行・送信する。
if ($row !== null && $row['status'] === 'active') {
    $token = bin2hex(random_bytes(32));
    $db = Database::connection();
    $stmt = $db->prepare(
        'INSERT INTO takeoff_member_credential_reissues (member_id, token_hash, expires_at)
         VALUES (:member_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
    );
    $stmt->execute(['member_id' => $row['id'], 'token_hash' => hash('sha256', $token)]);

    $reissueUrl = (getenv('APP_BASE_URL') ?: '') . '/member/passkey-reissue.html?token=' . urlencode($token);

    // TODO: 本番はSendmail経由のmail()関数で送信する（RFPインフラ要件に合わせCompose/SES等の外部サービスは使わない）
    @mail(
        $email,
        '【ていくおふ】パスキー再登録のご案内',
        "以下のリンクから30分以内にパスキーを再登録してください。\n{$reissueUrl}\n\nこのメールに心当たりがない場合は無視してください。"
    );
}

Http::jsonOutput(['ok' => true, 'message' => '該当するメールアドレスが登録されている場合、案内メールを送信しました']);
