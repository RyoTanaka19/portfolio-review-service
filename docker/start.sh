#!/bin/sh
# 本番（Render）で箱が起動するたびに実行する
set -e

# Render が指定するポート番号（PORT）で Apache を待ち受ける
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 設定と画面の道順をまとめておく（速くするため）
php artisan config:cache
php artisan route:cache

# データベースのテーブルを最新にする
php artisan migrate --force

# 選択肢のタグを登録する（何度実行しても、重複したり消えたりしない）
php artisan db:seed --class=TagSeeder --force
php artisan db:seed --class=UserTagsSeeder --force

exec apache2-foreground
