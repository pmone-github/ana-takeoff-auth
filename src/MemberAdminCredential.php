<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * 運用者（会員管理者）のパスキー（WebAuthn）クレデンシャル。
 * 一般会員（MemberCredential）とテーブルを分離し、権限境界を明確にする。
 */
final class MemberAdminCredential
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function create(
        int $adminId,
        string $credentialId,
        string $publicKey,
        int $signCount,
        ?string $deviceType,
        bool $backedUp,
        ?string $transports,
        ?string $label = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO takeoff_member_admin_credentials
                (admin_id, credential_id, public_key, sign_count, device_type, backed_up, transports, label)
             VALUES
                (:admin_id, :credential_id, :public_key, :sign_count, :device_type, :backed_up, :transports, :label)'
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'credential_id' => $credentialId,
            'public_key' => $publicKey,
            'sign_count' => $signCount,
            'device_type' => $deviceType,
            'backed_up' => $backedUp ? 1 : 0,
            'transports' => $transports,
            'label' => $label,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findByCredentialId(string $credentialId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_admin_credentials WHERE credential_id = :cid LIMIT 1');
        $stmt->execute(['cid' => $credentialId]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /** @return array<int, array> */
    public function listByAdminId(int $adminId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_admin_credentials WHERE admin_id = :admin_id');
        $stmt->execute(['admin_id' => $adminId]);

        return $stmt->fetchAll();
    }

    public function updateAfterUse(int $credentialRowId, int $newSignCount): void
    {
        $stmt = $this->db->prepare(
            'UPDATE takeoff_member_admin_credentials SET sign_count = :sign_count, last_used_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['sign_count' => $newSignCount, 'id' => $credentialRowId]);
    }
}
