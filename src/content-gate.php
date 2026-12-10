<?php

declare(strict_types=1);

/**
 * WordPressテンプレート側から呼び出す会員判定関数群。
 * 設計書6節「コンテンツ表示制御」に対応。WordPress標準の is_user_logged_in() とは完全に独立させる。
 *
 * フェーズ2（ASY環境への移設）でもこのファイルはそのまま移植し、
 * テンプレート側からは require 一発でこれらの関数を使えるようにする想定。
 */

require_once __DIR__ . '/bootstrap.php';

use TakeoffAuth\SessionService;

/**
 * 現在のリクエストが、ログイン済みの「ていくおふ」会員からのものかどうかを判定する。
 */
function takeoff_is_member_logged_in(): bool
{
    return takeoff_current_member() !== null;
}

/**
 * ログイン中の会員情報（takeoff_membersの行）を返す。未ログインならnull。
 */
function takeoff_current_member(): ?array
{
    static $cached = null;
    static $resolved = false;

    if ($resolved) {
        return $cached;
    }
    $resolved = true;

    $token = $_COOKIE['takeoff_member_session'] ?? null;
    if (!is_string($token) || $token === '') {
        return null;
    }

    $session = SessionService::forMember();
    $cached = $session->validate($token, 'takeoff_members');

    return $cached;
}
