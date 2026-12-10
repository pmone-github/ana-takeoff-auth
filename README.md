# ana-takeoff-auth

「ていくおふ」会員機能・独自認証コンポーネント（一般会員 member ／ 運用者 member-admin）。

## 位置づけ

- 対象：ANA総合研究所 季刊誌「ていくおふ」Web会員機能
- 関連設計書：PMOneプロジェクト内 `ていくおふ会員認証基盤_独自分離設計_改訂版.md`（および Claude Doc「ていくおふ会員機能 設計書」）
- 現フェーズ：**フェーズ1（PMOne AWS環境での開発・検証）**
  - 本番・STG確定バージョン（2026-12-11）：PHP 8.3.36 ／ RDS MySQL 8.4.11
  - PMOne AWS環境もこのバージョンに合わせて構築し、会員機能を先行開発したうえでASY環境（本番/STG）へコードを移植する
- **2026-12-11：設計を大きく変更**
  - 認証方式：メール＋パスワード＋OTP → **パスキー（WebAuthn/FIDO2）に統一**。パスワードは保持しない
  - 会員種別：A/B/C区分・招待トークン → **当面廃止、「登録済み／未登録」の二値のみ**
  - 運用者（member-admin）認証：VPN＋ID/Password → **VPN接続に加え、パスキーも必須**（多層防御）
  - インフラ：Docker（docker-compose） → **廃止。EC2上にApache+PHPを直接構築する構成に統一**
  - WordPressとの別ドメインJWT SSO連携・将来のWPプラグイン化（旧フェーズ2構想）は**未確定**。正式な設計決定として扱っていないため、本READMEでは言及のみに留める

## 構成

```
src/                        # 認証・会員管理のロジック本体（WordPressに依存しない）
  bootstrap.php                # 各エンドポイントの先頭でrequireする共通初期化
  Env.php                      # .envローダー（Dockerを使わないための簡易実装）
  Database.php                 # PDO接続
  Member.php                   # 一般会員（takeoff_members）
  MemberCredential.php         # 一般会員のパスキー（takeoff_member_credentials）
  MemberAdmin.php               # 運用者（takeoff_member_admins）
  MemberAdminCredential.php     # 運用者のパスキー（takeoff_member_admin_credentials）
  SessionService.php            # セッション発行・検証（会員・運用者共通、テーブル名のみ切替）
  AdminAuth.php                  # member-admin配下の認証ガード
  WebAuthnService.php            # パスキー登録・認証処理（lbuchs/webauthnのラッパー）
  Settings.php                   # 運用設定（キー・バリュー）
  Http.php                       # JSON入出力ヘルパー
  content-gate.php               # WordPressテンプレート向け takeoff_is_member_logged_in()
  JwtService.php                  # （保留）WordPressとの別ドメインSSO用。採用可否は未確定のため現在未使用
  keys/                            # JwtService用の鍵（.gitignore対象、現状未使用）

public/
  member/                      # 一般会員向けエンドポイント（WebAuthn登録・ログイン・パスキー再登録）
  member-admin/                # 運用者向けエンドポイント（パスキー登録・ログイン・会員管理・設定）

db/migrations/                # テーブル定義（DDL）。フェーズ2ではASY側RDSに同じ内容を適用
```

## 環境構築（EC2・ローカル共通、Docker不使用）

PMOne AWS環境の構築手順は別途「PMOneレンタルサーバー開発環境_検討メモ」およびUI/設計書の10-7節を参照。要点のみ：

```bash
# PHP 8.3.36（Remiリポジトリ）、Apache 2.4.x、MySQL 8.4系をRocky Linux 8上に直接インストール
composer install
cp .env.sample .env
# .env を編集してDB接続情報・WEBAUTHN_RP_ID等を設定

mysql -u root -p takeoff_auth < db/migrations/001-create-members.sql
mysql -u root -p takeoff_auth < db/migrations/002-create-member-admins.sql
mysql -u root -p takeoff_auth < db/migrations/003-create-settings.sql
```

`public/` をApacheのドキュメントルート配下に配置する。

## 認証方式

- 一般会員：**パスキー（WebAuthn）**。`navigator.credentials.create()` / `.get()` を使用。デバイス紛失時は「パスキー再登録」フロー（`passkey-reissue-*`）でメール経由の本人確認後に再登録する
- 運用者：VPN接続（ネットワーク層）＋**パスキー**。初回パスキー登録は `ADMIN_SETUP_SECRET` を知る運用担当のみが実行できる（DBに運用者行が事前作成されていることが前提）

## 命名ルール（将来のASY移設を見据えて）

RFP（インフラ技術要件定義）のファイル名規則に合わせ、ファイル・ディレクトリ名は半角英数字とハイフンのみを使用する（アンダースコア不可、ドットは拡張子の1つのみ）。

## 未確定事項（設計書11節とあわせて管理）

- `JwtService.php`（WordPressとの別ドメインSSO・将来のWPプラグイン化構想）の採用可否
- 管理画面の異常検知・アラート通知の実装（8-1節）
- `ADMIN_SETUP_SECRET` のローテーション運用

## デプロイ

フェーズ1では、既存の `ana-souken-web` の踏み台経由デプロイとは別方式（EC2へ直接 `git pull`）を採用。詳細は設計書10-7節を参照。
