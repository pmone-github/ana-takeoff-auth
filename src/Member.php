<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * 一般会員（ていくおふ）。takeoff_members テーブルへのアクセスをまとめる。
 * 2026-12-11：A/B/C会員種別・パスワードを廃止。登録済み／未登録の二値のみ、認証はパスキー。
 */
final class Member
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function register(
        string $name,
        string $email,
        ?string $companyName = null,
        string $registrationSource = 'web_public'
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO takeoff_members (name, email, company_name, registration_source)
             VALUES (:name, :email, :company_name, :registration_source)'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $this->normalizeEmail($email),
            'company_name' => $companyName,
            'registration_source' => $registrationSource,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_members WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $this->normalizeEmail($email)]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM takeoff_members WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function isEmailRegistered(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function touchLastLogin(int $memberId): void
    {
        $stmt = $this->db->prepare('UPDATE takeoff_members SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $memberId]);
    }

    public function listAll(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, company_name, status, registered_at, last_login_at
             FROM takeoff_members ORDER BY registered_at DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function updateStatus(int $memberId, string $status): void
    {
        if (!in_array($status, ['active', 'suspended', 'withdrawn'], true)) {
            throw new \InvalidArgumentException("不正なstatus: {$status}");
        }

        $withdrawnAt = $status === 'withdrawn' ? ', withdrawn_at = NOW()' : '';
        $stmt = $this->db->prepare(
            "UPDATE takeoff_members SET status = :status{$withdrawnAt} WHERE id = :id"
        );
        $stmt->execute(['status' => $status, 'id' => $memberId]);
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
