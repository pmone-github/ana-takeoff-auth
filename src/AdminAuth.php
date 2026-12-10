<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * member-admin配下の各エンドポイント共通：運用者ログイン必須のガード。
 * ネットワーク層のVPN制限は別途Apache/セキュリティグループ側で担保する前提（多層防御の一層目）。
 */
final class AdminAuth
{
    public static function requireLogin(): array
    {
        $token = $_COOKIE['takeoff_member_admin_session'] ?? null;
        if (!is_string($token) || $token === '') {
            Http::jsonError('ログインが必要です', 401);
        }

        $session = SessionService::forAdmin();
        $admin = $session->validate($token, 'takeoff_member_admins');

        if ($admin === null) {
            Http::jsonError('セッションが無効です。再度ログインしてください', 401);
        }

        return $admin;
    }
}
