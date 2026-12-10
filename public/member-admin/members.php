<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use TakeoffAuth\AdminAuth;
use TakeoffAuth\Http;
use TakeoffAuth\Member;

/**
 * 会員一覧（7節「会員一覧・検索」の最小実装）。
 * GET: 一覧取得。将来：検索・絞り込み・ソートを追加（11節未決事項）。
 */

Http::startSecureSession();
$admin = AdminAuth::requireLogin();

$limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$member = new Member();
Http::jsonOutput(['members' => $member->listAll($limit, $offset)]);
