#!/bin/bash
# ============================================
# Unggah Tik HD — Deploy Script
# Run after project files are in /var/www/unggah-tik-hd/
# ============================================
set -e

PROJECT_DIR="/var/www/unggah-tik-hd"
cd $PROJECT_DIR

echo "🚀 Deploying Unggah Tik HD..."

# 1. Install dependencies
echo "📦 Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader

# 2. Setup .env
if [ ! -f .env ]; then
    echo "⚙️ Creating .env..."
    cp .env.example .env
    php artisan key:generate
fi

# Update .env for production
sed -i 's/APP_ENV=.*/APP_ENV=production/' .env
sed -i 's/APP_DEBUG=.*/APP_DEBUG=false/' .env
SERVER_IP=$(hostname -I | awk '{print $1}')
sed -i "s|APP_URL=.*|APP_URL=http://${SERVER_IP}|" .env
sed -i 's/DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
sed -i 's/DB_DATABASE=.*/DB_DATABASE=tiktok_hd/' .env
sed -i 's/DB_USERNAME=.*/DB_USERNAME=tiktok/' .env
sed -i 's/DB_PASSWORD=.*/DB_PASSWORD=TikTokHD2026!/' .env

# 3. Create storage directories
echo "📁 Setting up storage..."
mkdir -p storage/app/videos
mkdir -p storage/logs
mkdir -p storage/framework/cache
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p bootstrap/cache

# 4. Set permissions
echo "🔐 Setting permissions..."
sudo chown -R www-data:www-data $PROJECT_DIR
sudo chmod -R 775 $PROJECT_DIR/storage
sudo chmod -R 775 $PROJECT_DIR/bootstrap/cache

# 5. Run migrations
echo "🗄️ Running migrations..."
php artisan migrate --force

# 6. Cache config and routes
echo "⚡ Caching config..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Create storage link
php artisan storage:link

# 8. Setup Nginx
echo "🌐 Configuring Nginx..."
sudo cp nginx.conf /etc/nginx/sites-available/unggah-tik-hd
sudo ln -sf /etc/nginx/sites-available/unggah-tik-hd /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl restart nginx
sudo systemctl restart php8.3-fpm

# 9. Get server IP
SERVER_IP=$(hostname -I | awk '{print $1}')

echo ""
echo "============================================"
echo "✅ DEPLOYMENT SUCCESSFUL!"
echo "============================================"
echo ""
echo "🌐 Website: http://$SERVER_IP"
echo "📊 Dashboard: http://$SERVER_IP/admin"
echo ""
echo "📁 Project: $PROJECT_DIR"
echo "🗄️ Database: tiktok_hd"
echo "🎬 FFmpeg: $(which ffmpeg)"
echo ""
echo "============================================"
