FROM php:8.3.36-apache

# 認証コンポーネントに必要な拡張
# - pdo_mysql / mysqli : 会員・OTP・セッションテーブルへのDBアクセス
# - openssl は PHP 標準で組み込み済み（JWTの署名・検証に使用、追加インストール不要）
RUN docker-php-ext-install pdo pdo_mysql mysqli

# HTTPS化（自己署名または取得した証明書を ./certs に配置する想定）
RUN a2enmod ssl rewrite

WORKDIR /var/www/html
