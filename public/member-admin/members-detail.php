<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\AdminAuth;
use TakeoffAuth\Http;
use TakeoffAuth\Member;
use TakeoffAuth\MemberCredential;

/**
 * 会員詳細・編集（7節）。
 * GET  ?id=123                               … 詳細表示（保有パスキー一覧を含む）
 * POST { id, action: "status", status }      … ステータス変更（active/suspended/withdrawn）
 * POST { id, action: "reissue_passkey" }      … パスキー再登録メール送信代行
 */

Http::startSecureSession();
$admin = AdminAuth::requireLogin();

$member = new Member();
$memberCredential = new MemberCredential();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int) ($_GET['id'] ?? 0);
    $row = $member->findById($id);
    if ($row === null) {
        Http::jsonError('会員が見つかりません', 404);
    }

    $credentials = array_map(
        static fn (array $c): array => [
            'id' => $c['id'],
            'device_type' => $c['device_type'],
            'created_at' => $c['created_at'],
            'last_used_at' => $c['last_used_at'],
            'label' => $c['label'],
        ],
        $memberCredential->listByMemberId($id)
    );

    Http::jsonOutput(['member' => $row, 'credentials' => $credentials]);
}

$input = Http::jsonInput();
$id = (int) ($input['id'] ?? 0);
$action = (string) ($input['action'] ?? '');

$row = $member->findById($id);
if ($row === null) {
    Http::jsonError('会員が見つかりません', 404);
}

if ($action === 'status') {
    $status = (string) ($input['status'] ?? '');
    $member->updateStatus($id, $status);
    (new \TakeoffAuth\MemberAdmin())->logAction((int) $admin['id'], 'member.status_change', $id, "status={$status}");
    Http::jsonOutput(['ok' => true]);
}

if ($action === 'reissue_passkey') {
    // public/member/passkey-reissue-request.php と同じ発行ロジックを運用者代行で実行
    $token = bin2hex(random_bytes(32));
    $db = \TakeoffAuth\Database::connection();
    $stmt = $db->prepare(
        'INSERT INTO takeoff_member_credential_reissues (member_id, token_hash, expires_at)
         VALUES (:member_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
    );
    $stmt->execute(['member_id' => $id, 'token_hash' => hash('sha256', $token)]);

    $reissueUrl = (getenv('APP_BASE_URL') ?: '') . '/member/passkey-reissue.html?token=' . urlencode($token);
    @mail($row['email'], '【ていくおふ】パスキー再登録のご案内（運用者代行）', "以下のリンクから30分以内にパスキーを再登録してください。\n{$reissueUrl}");

    (new \TakeoffAuth\MemberAdmin())->logAction((int) $admin['id'], 'member.credential_reissue_request', $id);
    Http::jsonOutput(['ok' => true]);
}

Http::jsonError('不明なactionです', 400);
