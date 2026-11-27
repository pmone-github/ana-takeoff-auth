# ana-takeoff-auth

「ていくおふ」会員機能・独自認証コンポーネント（一般会員 member ／ 会員管理者 member-admin）。

## 位置づけ

- 対象：ANA総合研究所 季刊誌「ていくおふ」Web会員機能
- 関連設計書：PMOneプロジェクト内 `claude_会員タイプ管理_第1期設計.md`
- 現フェーズ：**フェーズ1（開発・検証期間限定）**
  - PMOne AWS環境（本リポジトリ）で、ASYの12/10アップデート後と同じバージョン（PHP 8.3.36／MySQL 8.4.11）をターゲットに先行開発
  - WordPress（`ana-souken-web`、ASY STG環境）とは別ドメインで動作させ、署名付きトークン（JWT）によるSSOで連携
- 将来（フェーズ2・12/10以降）：`src/` の中身を `ana-souken-web` 側のプラグインとして移設し、`ana-ri.co.jp` 上でWordPressと同一ドメイン・同一DBで動作させる。`public/` 配下（フェーズ1限定のブリッジ部分）はその時点で廃止。

## 構成

```
src/                   # 認証・会員管理のロジック本体（WordPressに依存しない。フェーズ2でそのまま移設）
  Member.php             # 一般会員（takeoff_members）
  MemberAdmin.php         # 会員管理者（takeoff_member_admins）
  OtpService.php          # パスコード生成・検証
  SessionService.php      # セッション発行・検証
  JwtService.php          # JWT署名・検証（フェーズ1のSSO連携用。フェーズ2で廃止予定）

public/                # フェーズ1限定：単独で動作するエンドポイント群
  member/                 # 一般会員（A/B/C）向け
    login.php
    login-verify.php
    register.php
    register-verify.php
    password-reset.php
    password-reset-verify.php
    logout.php
  member-admin/           # 会員管理者（青丹社／ANA総研関係者）向け
    login.php
    members.php
    members-detail.php
    settings-otp.php

db/migrations/         # テーブル定義（DDL）。フェーズ2ではASY側RDSに同じ内容を適用
docker/                # 開発・検証環境用（PHP 8.3.36 + MySQL 8.4.11）
```

## ローカル・EC2共通：環境構築

```bash
cd docker
cp .env.sample .env
# .env を編集してパスワードを設定（本ファイルはGit管理対象外）
docker compose up -d
```

## 命名ルール（将来のASY移設を見据えて）

RFP（インフラ技術要件定義）のファイル名規則に合わせ、ファイル・ディレクトリ名は半角英数字とハイフンのみを使用する（アンダースコア不可、ドットは拡張子の1つのみ）。

## 認証方式

- 一般会員：メール＋パスワード＋状況に応じたパスコード（ワンタイムコード）認証。タイミングは `member-admin` の設定画面（`takeoff_otp_trigger_mode`）で変更可能（初期値：新しい端末からのログイン時のみ）。
- 会員管理者：VPN接続＋ID・Password認証を基本とし、パスコード認証は現時点では対象外（`claude_ていくおふ情報管理者アクセス経路_説明資料メモ_2026-11-09.md` の方針に準拠）。

## デプロイ

フェーズ1では、既存の `ana-souken-web` の踏み台経由デプロイとは別方式（EC2へ直接 `git pull` → `docker compose up -d --build`）を採用。詳細は別途デプロイ手順書を整備予定。
