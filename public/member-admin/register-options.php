<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\MemberAdmin;
use TakeoffAuth\MemberAdminCredential;
use TakeoffAuth\WebAuthnService;

/**
 * 運用者の初回パスキー登録。
 * 前提：対象の email で takeoff_member_admins 行がPMOne/ASY運用担当により事前作成済みであること
 *       （自己申告による運用者アカウント新規作成は行わない）。
 * 本番導入前に ADMIN_SETUP_SECRET のローテーション運用を確定すること（11節要確認事項に追記予定）。
 */

Http::startSecureSession();
$input = Http::jsonInput();

$email = trim((string) ($input['email'] ?? ''));
$setupSecret = (string) ($input['setup_secret'] ?? '');

$expectedSecret = getenv('ADMIN_SETUP_SECRET') ?: '';
if ($expectedSecret === '' || !hash_equals($expectedSecret, $setupSecret)) {
    Http::jsonError('認証に失敗しました', 403);
}

$memberAdmin = new MemberAdmin();
$admin = $memberAdmin->findByEmail($email);

if ($admin === null || $admin['status'] !== 'active') {
    Http::jsonError('運用者アカウントが見つかりません', 404);
}

$adminCredential = new MemberAdminCredential();
$existingIds = array_map(
    static fn (array $c): string => $c['credential_id'],
    $adminCredential->listByAdminId((int) $admin['id'])
);

$webAuthn = new WebAuthnService();
// user.id は会員側のIDと名前空間が衝突しないよう 'admin-' を付与する
// （生の数値IDだと、member側や過去の診断で使われた同じ数値と衝突し、
// 認証器側で「既に登録済みのクレデンシャル」として弾かれることがあるため）。
$result = $webAuthn->registrationOptions('admin-' . $admin['id'], $admin['email'], $admin['name'], $existingIds);

$_SESSION['pending_admin_registration'] = [
    'admin_id' => $admin['id'],
    'challenge' => base64_encode($result['challenge']),
];

Http::jsonOutput($result['args']);
