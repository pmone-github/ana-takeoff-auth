<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\Http;
use TakeoffAuth\MemberAdmin;
use TakeoffAuth\MemberAdminCredential;
use TakeoffAuth\WebAuthnService;

Http::startSecureSession();
$input = Http::jsonInput();

$email = trim((string) ($input['email'] ?? ''));
if ($email === '') {
    Http::jsonError('メールアドレスを入力してください');
}

$memberAdmin = new MemberAdmin();
$admin = $memberAdmin->findByEmail($email);

$credentialIds = [];
if ($admin !== null && $admin['status'] === 'active') {
    $adminCredential = new MemberAdminCredential();
    foreach ($adminCredential->listByAdminId((int) $admin['id']) as $cred) {
        $credentialIds[] = $cred['credential_id'];
    }
}

$webAuthn = new WebAuthnService();
$result = $webAuthn->authenticationOptions($credentialIds);

$_SESSION['pending_admin_login'] = ['challenge' => base64_encode($result['challenge'])];

Http::jsonOutput(['publicKey' => $result['args']]);
