-- 会員管理者（青丹社／ANA総研関係者）。一般会員(takeoff_members)とは別テーブルで管理する。
-- 2026-12-11変更：管理画面ログインもパスキー（WebAuthn）に統一。パスワード列は廃止。
-- VPN接続制限（ネットワーク層）は従来どおり維持し、パスキーと合わせた多層防御とする。

CREATE TABLE IF NOT EXISTS takeoff_member_admins (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    organization    ENUM('seitansha', 'ana_ri') NOT NULL,
    status          ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS takeoff_member_admin_credentials (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id        BIGINT UNSIGNED NOT NULL,
    credential_id   VARBINARY(255) NOT NULL UNIQUE,
    public_key      VARBINARY(1024) NOT NULL,
    sign_count      BIGINT UNSIGNED NOT NULL DEFAULT 0,
    device_type     VARCHAR(50)  NULL,
    backed_up       TINYINT(1)   NOT NULL DEFAULT 0,
    transports      VARCHAR(255) NULL,
    label           VARCHAR(100) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at    DATETIME NULL,
    FOREIGN KEY (admin_id) REFERENCES takeoff_member_admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS takeoff_member_admin_sessions (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id            BIGINT UNSIGNED NOT NULL,
    session_token_hash  VARCHAR(255) NOT NULL,
    ip_address          VARCHAR(45) NULL,
    user_agent          VARCHAR(255) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at          DATETIME NOT NULL,
    FOREIGN KEY (admin_id) REFERENCES takeoff_member_admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 運用者の操作ログ（誰が・いつ・どの会員データを変更したか。11節未決事項4参照）
CREATE TABLE IF NOT EXISTS takeoff_member_admin_audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id        BIGINT UNSIGNED NOT NULL,
    action          VARCHAR(100) NOT NULL,   -- 例：member.status_change / member.credential_reissue_request
    target_member_id BIGINT UNSIGNED NULL,
    detail          VARCHAR(500) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES takeoff_member_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
