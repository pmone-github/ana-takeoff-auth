<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * 会員管理者（青丹社／ANA総研関係者）。takeoff_member_admins へのアクセス。
 * 2026-12-11：パスワードを廃止しパスキー（WebAuthn）に統一。VPN接続制限と合わせた多層防御とする。
 */
final class MemberAdmin
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_admins WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_admins WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function touchLastLogin(int $adminId): void
    {
        $stmt = $this->db->prepare('UPDATE takeoff_member_admins SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $adminId]);
    }

    public function logAction(int $adminId, string $action, ?int $targetMemberId = null, ?string $detail = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO takeoff_member_admin_audit_logs (admin_id, action, target_member_id, detail)
             VALUES (:admin_id, :action, :target_member_id, :detail)'
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'target_member_id' => $targetMemberId,
            'detail' => $detail,
        ]);
    }
}
