<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * 一般会員のパスキー（WebAuthn）クレデンシャル。takeoff_member_credentials へのアクセス。
 */
final class MemberCredential
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function create(
        int $memberId,
        string $credentialId,
        string $publicKey,
        int $signCount,
        ?string $deviceType,
        bool $backedUp,
        ?string $transports,
        ?string $label = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO takeoff_member_credentials
                (member_id, credential_id, public_key, sign_count, device_type, backed_up, transports, label)
             VALUES
                (:member_id, :credential_id, :public_key, :sign_count, :device_type, :backed_up, :transports, :label)'
        );
        $stmt->execute([
            'member_id' => $memberId,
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
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_credentials WHERE credential_id = :cid LIMIT 1');
        $stmt->execute(['cid' => $credentialId]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /** @return array<int, array> */
    public function listByMemberId(int $memberId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_member_credentials WHERE member_id = :member_id');
        $stmt->execute(['member_id' => $memberId]);

        return $stmt->fetchAll();
    }

    public function updateAfterUse(int $credentialRowId, int $newSignCount): void
    {
        $stmt = $this->db->prepare(
            'UPDATE takeoff_member_credentials SET sign_count = :sign_count, last_used_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['sign_count' => $newSignCount, 'id' => $credentialRowId]);
    }
}
