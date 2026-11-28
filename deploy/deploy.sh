#!/usr/bin/env bash
# One-time setup on an Ubuntu 22.04/24.04 VPS. Run as a sudo user from the project root (/var/www/vending).
set -euo pipefail

sudo apt-get update
sudo apt-get install -y nginx mysql-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl unzip composer

composer install --no-dev --optimize-autoloader

DB_PASS=$(openssl rand -hex 16)
sudo mysql -e "CREATE DATABASE IF NOT EXISTS vending CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'vending'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON vending.* TO 'vending'@'localhost'; FLUSH PRIVILEGES;"
sudo mysql vending < database/schema.sql
sudo mysql vending < database/seed.sql

if [ ! -f .env ]; then
  cp .env.example .env
  sed -i "s/^APP_ENV=.*/APP_ENV=production/; s/^APP_DEBUG=.*/APP_DEBUG=false/" .env
  sed -i "s/^DB_USER=.*/DB_USER=vending/; s/^DB_PASS=.*/DB_PASS=${DB_PASS}/" .env
  sed -i "s/^JWT_SECRET=.*/JWT_SECRET=$(openssl rand -hex 32)/" .env
  echo "Edit APP_URL in .env to your domain."
fi

sudo chown -R www-data:www-data .
sudo cp deploy/nginx.conf /etc/nginx/sites-available/vending
sudo ln -sf /etc/nginx/sites-available/vending /etc/nginx/sites-enabled/vending
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
echo "Done. Optional HTTPS: sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx"
