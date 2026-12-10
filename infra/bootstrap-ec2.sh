#!/usr/bin/env bash
# ていくおふ会員機能 PMOne AWS先行開発環境 セットアップスクリプト
# 対象OS: Rocky Linux 8（本番RHEL 8.7.0に最も近い構成）
# 設計書10-7節のPMOne AWS環境仕様に準拠。EC2インスタンス上でrootまたはsudo権限で実行する。
#
# 使い方:
#   1. EC2インスタンスにSSH接続する
#   2. このファイルを転送する（scpや `cat > bootstrap-ec2.sh` での貼り付けでも可）
#   3. sudo bash bootstrap-ec2.sh
#
# 冪等性に配慮しているが、本番運用スクリプトではなく開発環境セットアップ用。
# 実行前に .env の DB_PASSWORD 等は別途安全な値に差し替えること。

set -euo pipefail

echo "=== 1. OSアップデート ==="
dnf -y update

echo "=== 2. Remiリポジトリ追加（PHP 8.3系用） ==="
dnf -y install epel-release
dnf -y install https://rpms.remirepo.net/enterprise/remi-release-8.rpm
dnf module reset php -y
dnf module enable php:remi-8.3 -y

echo "=== 3. Apache + PHP 8.3 インストール ==="
dnf -y install httpd php php-cli php-common php-mysqlnd php-mbstring php-xml php-opcache php-gd

php -v | grep -q "8.3" && echo "PHP 8.3系を確認" || { echo "PHPバージョンが想定と異なります。composer.jsonのrequireと合わせて確認してください"; }

echo "=== 4. MySQL 8.4 インストール ==="
# RockyのデフォルトモジュールにMySQL 8.4系がない場合はMySQL公式リポジトリを使用
if ! rpm -q mysql84-community-release >/dev/null 2>&1; then
    dnf -y install https://dev.mysql.com/get/mysql84-community-release-el8-1.noarch.rpm
fi
dnf -y module disable mysql -y || true
dnf -y install mysql-community-server
systemctl enable --now mysqld

echo "=== 5. Composer インストール ==="
if ! command -v composer >/dev/null 2>&1; then
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f composer-setup.php
fi

echo "=== 6. ディレクトリ構成（本番と同じパス構造を再現） ==="
mkdir -p /home/web-home/ana-ri/app-docs/cgi-bin
echo "→ /home/web-home/ana-ri/app-docs/ 配下にアプリを配置する想定（設計書10-3節参照）"

echo "=== 7. Apache 起動・自動起動設定 ==="
systemctl enable --now httpd

echo "=== 8. ファイアウォール（念のためローカルのfirewalldも確認。実際の制限はセキュリティグループ側で行う） ==="
systemctl is-active firewalld >/dev/null 2>&1 && firewall-cmd --permanent --add-service=https && firewall-cmd --reload || true

cat <<'EOF'

=== ここから先は手動確認・設定が必要 ===

1. MySQL初期パスワードの確認・変更:
     sudo grep 'temporary password' /var/log/mysqld.log
     mysql_secure_installation

2. アプリ用DB・ユーザー作成:
     mysql -u root -p <<SQL
     CREATE DATABASE takeoff_auth CHARACTER SET utf8mb4;
     CREATE USER 'takeoff_app'@'localhost' IDENTIFIED BY '強力なパスワードに置き換え';
     GRANT ALL PRIVILEGES ON takeoff_auth.* TO 'takeoff_app'@'localhost';
     FLUSH PRIVILEGES;
     SQL

3. リポジトリのclone・配置:
     cd /home/web-home/ana-ri/app-docs
     git clone <リポジトリのURL> .
     composer install
     cp .env.sample .env
     vi .env   # DB_PASSWORD, WEBAUTHN_RP_ID, ADMIN_SETUP_SECRET 等を設定

4. マイグレーション適用:
     mysql -u takeoff_app -p takeoff_auth < db/migrations/001-create-members.sql
     mysql -u takeoff_app -p takeoff_auth < db/migrations/002-create-member-admins.sql
     mysql -u takeoff_app -p takeoff_auth < db/migrations/003-create-settings.sql

5. Apache VirtualHost設定（/etc/httpd/conf.d/takeoff-auth.conf）:
     DocumentRoot を app-docs/public に向ける。HTTPS化（自己署名証明書で可、設計書10-7節参照）。

6. HTTPS（自己署名証明書の例）:
     mkdir -p /etc/ssl/takeoff-auth
     openssl req -x509 -nodes -days 825 -newkey rsa:2048 \
       -keyout /etc/ssl/takeoff-auth/privkey.pem \
       -out /etc/ssl/takeoff-auth/fullchain.pem \
       -subj "/CN=<EC2のドメインまたはIP>"
     dnf -y install mod_ssl
     # /etc/httpd/conf.d/ssl.conf 等でSSLCertificateFile/SSLCertificateKeyFileを上記に設定

EOF

echo "=== セットアップスクリプト完了 ==="
