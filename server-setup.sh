#!/bin/bash
# ============================================
# Unggah Tik HD — Oracle Cloud Free Tier Setup
# Ubuntu 22.04/24.04 ARM64
# ============================================
set -e

echo "🚀 Setting up Unggah Tik HD on Oracle Cloud..."

# 1. Update system
echo "📦 Updating system..."
sudo apt update && sudo apt upgrade -y

# 2. Install PHP 8.3
echo "🐘 Installing PHP 8.3..."
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3 php8.3-fpm php8.3-mysql php8.3-xml php8.3-mbstring \
    php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath php8.3-intl php8.3-cli \
    php8.3-common php8.3-tokenizer php8.3-fileinfo

# 3. Install MySQL
echo "🗄️ Installing MySQL..."
sudo apt install -y mysql-server
sudo systemctl start mysql
sudo systemctl enable mysql

# 4. Install FFmpeg
echo "🎬 Installing FFmpeg..."
sudo apt install -y ffmpeg

# 5. Install Nginx
echo "🌐 Installing Nginx..."
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx

# 6. Install Composer
echo "📥 Installing Composer..."
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# 7. Create database
echo "🗄️ Creating database..."
sudo mysql -e "CREATE DATABASE IF NOT EXISTS tiktok_hd;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'tiktok'@'localhost' IDENTIFIED BY 'TikTokHD2026!';"
sudo mysql -e "GRANT ALL PRIVILEGES ON tiktok_hd.* TO 'tiktok'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"

# 8. Create project directory
echo "📁 Setting up project..."
sudo mkdir -p /var/www/unggah-tik-hd
sudo chown -R $USER:www-data /var/www/unggah-tik-hd

# 9. Configure PHP
echo "⚙️ Configuring PHP..."
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 500M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 510M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/max_execution_time = .*/max_execution_time = 3600/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/memory_limit = .*/memory_limit = 512M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/max_input_time = .*/max_input_time = 600/' /etc/php/8.3/fpm/php.ini

# 10. Setup firewall
echo "🔥 Configuring firewall..."
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save 2>/dev/null || true

echo ""
echo "✅ Base setup complete!"
echo ""
echo "Next steps:"
echo "1. Upload your project to /var/www/unggah-tik-hd/"
echo "2. Run: sudo bash /var/www/unggah-tik-hd/deploy.sh"
echo ""
