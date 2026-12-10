<?php

declare(strict_types=1);

namespace TakeoffAuth;

/**
 * DB接続を1つだけ作って使い回すための共通クラス。
 * 接続情報は.env（Env::load()でロード済み）の環境変数から読む。
 * 2026-12-11：Docker前提の既定値（host=db等）を廃止し、EC2直接構成向けに変更。
 */
final class Database
{
    private static ?\PDO $instance = null;

    public static function connection(): \PDO
    {
        if (self::$instance === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $name = getenv('DB_NAME') ?: 'takeoff_auth';
            $user = getenv('DB_USER') ?: 'takeoff_app';
            $pass = getenv('DB_PASSWORD') ?: '';
            $port = getenv('DB_PORT') ?: '3306';

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            self::$instance = new \PDO($dsn, $user, $pass, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$instance;
    }
}
