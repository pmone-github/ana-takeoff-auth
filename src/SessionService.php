<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * ログインセッションの発行・検証・破棄。
 * Cookieには平文トークンを入れ、DBにはハッシュのみ保存する。
 * 一般会員・運用者のどちらにも使えるよう、対象テーブル・FK列名をコンストラクタで指定する。
 *
 * 2026-12-11：OTP採用時にあった「この端末を記憶する」（device_fingerprint_hash / trusted_until）は
 * パスキー採用により不要になったため廃止（パスキー自体が強い認証要素のため）。
 */
final class SessionService
{
    private \PDO $db;
    private const SESSION_TTL_SECONDS = 60 * 60 * 24; // 24時間

    public function __construct(
        private readonly string $table,
        private readonly string $ownerColumn,
        ?\PDO $db = null
    ) {
        $this->db = $db ?? Database::connection();
    }

    public static function forMember(?\PDO $db = null): self
    {
        return new self('takeoff_member_sessions', 'member_id', $db);
    }

    public static function forAdmin(?\PDO $db = null): self
    {
        return new self('takeoff_member_admin_sessions', 'admin_id', $db);
    }

    public function create(int $ownerId, ?string $ipAddress = null, ?string $userAgent = null): string
    {
        $token = bin2hex(random_bytes(32));

        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table} ({$this->ownerColumn}, session_token_hash, ip_address, user_agent, expires_at)
             VALUES (:owner_id, :token_hash, :ip, :ua, DATE_ADD(NOW(), INTERVAL :ttl SECOND))"
        );
        $stmt->execute([
            'owner_id' => $ownerId,
            'token_hash' => hash('sha256', $token),
            'ip' => $ipAddress,
            'ua' => $userAgent,
            'ttl' => self::SESSION_TTL_SECONDS,
        ]);

        return $token;
    }

    /**
     * トークンを検証し、紐づく所有者レコード（会員 or 運用者）を返す。
     */
    public function validate(string $token, string $ownerTable): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT o.* FROM {$this->table} s
             JOIN {$ownerTable} o ON o.id = s.{$this->ownerColumn}
             WHERE s.session_token_hash = :token_hash AND s.expires_at > NOW()
             LIMIT 1"
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function destroy(string $token): void
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE session_token_hash = :token_hash");
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
    }
}
