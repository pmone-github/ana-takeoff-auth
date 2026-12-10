-- ていくおふ会員認証基盤_独自分離設計_改訂版.md（2026-12-11改訂：パスキー採用）に基づくテーブル定義
-- MySQL 8.4.11 ターゲット（本番RDSと同じメジャー・マイナーバージョン）
--
-- 2026-12-11変更点：
--   ・member_type（A/B/C）区分は当面実装しないため廃止。会員は「登録済み／未登録」の二値のみ
--   ・パスキー（WebAuthn）採用に伴い password_hash 列を廃止、takeoff_member_credentials を新設
--   ・招待トークン（takeoff_invite_tokens）はB会員（紙の購読者）向けの仕組みのため、当面不要として廃止

CREATE TABLE IF NOT EXISTS takeoff_members (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    company_name    VARCHAR(255) NULL,                        -- 任意項目
    status          ENUM('active', 'suspended', 'withdrawn') NOT NULL DEFAULT 'active',
    plan            VARCHAR(20)  NOT NULL DEFAULT 'free',      -- 将来のランク・サブスク用。当面は 'free' 固定
    email_verified  TINYINT(1)   NOT NULL DEFAULT 0,           -- 当面は未使用（5-2節：メール認証は必須にしない方針）
    registration_source VARCHAR(100) NULL DEFAULT 'web_public',
    registered_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME     NULL,
    withdrawn_at    DATETIME     NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- パスキー（WebAuthn）クレデンシャル。1会員が複数デバイスのパスキーを登録できるよう1対多。
CREATE TABLE IF NOT EXISTS takeoff_member_credentials (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id       BIGINT UNSIGNED NOT NULL,
    credential_id   VARBINARY(255) NOT NULL UNIQUE,
    public_key      VARBINARY(1024) NOT NULL,
    sign_count      BIGINT UNSIGNED NOT NULL DEFAULT 0,
    device_type     VARCHAR(50)  NULL,     -- platform（生体認証等） / cross-platform（セキュリティキー等）
    backed_up       TINYINT(1)   NOT NULL DEFAULT 0,
    transports      VARCHAR(255) NULL,
    label           VARCHAR(100) NULL,      -- 会員が識別しやすいようデバイス名等を保持（任意）
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at    DATETIME     NULL,
    FOREIGN KEY (member_id) REFERENCES takeoff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS takeoff_member_sessions (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id           BIGINT UNSIGNED NOT NULL,
    session_token_hash  VARCHAR(255) NOT NULL,
    ip_address          VARCHAR(45) NULL,
    user_agent          VARCHAR(255) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at          DATETIME NOT NULL,
    FOREIGN KEY (member_id) REFERENCES takeoff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- パスキー再登録（旧パスワードリセットに相当。デバイス紛失・機種変更時の本人確認用）
CREATE TABLE IF NOT EXISTS takeoff_member_credential_reissues (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id       BIGINT UNSIGNED NOT NULL,
    token_hash      VARCHAR(255) NOT NULL,
    expires_at      DATETIME NOT NULL,
    used_at         DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES takeoff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
