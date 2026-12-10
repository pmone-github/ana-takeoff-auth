<?php

declare(strict_types=1);

/**
 * 各エンドポイントの先頭で require するブートストラップ。
 * ・TakeoffAuth\ 以下の自作クラスは独自オートローダー（Composer不要）
 * ・lbuchs/webauthn 等の外部ライブラリは Composer の vendor/autoload.php に委ねる
 *   （`composer install` が未実行の環境では WebAuthnService 利用時に例外を投げる）
 */
require __DIR__ . '/autoload.php';

$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
}

require __DIR__ . '/Env.php';
TakeoffAuth\Env::load(__DIR__ . '/../.env');
