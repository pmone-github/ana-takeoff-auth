-- 運用中に会員管理者が変更できる設定値（キー・バリュー形式）
-- 2026-12-11変更：OTP関連の設定（otp_trigger_mode）はパスキー採用により不要になったため削除。
-- 将来の運用設定（例：メンテナンスモード等）向けの器として表のみ残す。

CREATE TABLE IF NOT EXISTS takeoff_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
