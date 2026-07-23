# 🚀 Deploy Unggah Tik HD ke Oracle Cloud Free Tier

## Langkah 1: Daftar Oracle Cloud
1. Buka https://www.oracle.com/cloud/free/
2. Klik **Start for Free**
3. Isi data diri (butuh kartu kredit/debit untuk verifikasi, TIDAK dipotong)
4. Pilih **Home Region** terdekat: `Singapore` atau `Tokyo`

## Langkah 2: Buat VM Instance
1. Login ke Oracle Cloud Console
2. Menu: **Compute** → **Instances** → **Create Instance**
3. Setting:
   - **Name:** `unggah-tik-hd`
   - **Image:** Ubuntu 22.04 Minimal aarch64 (ARM)
   - **Shape:** VM.Standard.A1.Flex (Always Free)
   - **OCPUS:** 1 (cukup, gratis)
   - **Memory:** 6 GB
   - **Boot Volume:** 50 GB
4. **Add SSH Keys:** Download key pair atau paste public key kamu
5. Klik **Create**

## Langkah 3: Setup Server
```bash
# Connect ke server (ganti IP)
ssh ubuntu@<SERVER_IP>

# Upload setup script
scp server-setup.sh ubuntu@<SERVER_IP>:~/

# Run setup
sudo bash ~/server-setup.sh
```

## Langkah 4: Upload Project
```bash
# Dari komputer lokal, upload project
scp -r . ubuntu@<SERVER_IP>:/var/www/unggah-tik-hd/

# Atau pakai git (lebih mudah update)
ssh ubuntu@<SERVER_IP>
cd /var/www/unggah-tik-hd
sudo bash deploy.sh
```

## Langkah 5: Buka di Browser
```
http://<SERVER_IP>
```

---

## Update Project
```bash
# SSH ke server
ssh ubuntu@<SERVER_IP>

# Pull update (kalau pakai git)
cd /var/www/unggah-tik-hd
git pull
composer install --no-dev
php artisan migrate --force
php artisan config:cache
sudo chown -R www-data:www-data .
```

## Troubleshooting
```bash
# Cek status service
sudo systemctl status nginx
sudo systemctl status php8.3-fpm
sudo systemctl status mysql

# Cek log error
sudo tail -f /var/log/nginx/error.log
sudo tail -f storage/logs/laravel.log

# Cek FFmpeg
ffmpeg -version
```
