@echo off
rem Jalankan SIMRS di PC ini: HTTP port 8000 (agent PC user + browser) dan HTTPS port 8443 (kamera foto selfie).
rem Cukup klik dua kali file ini. Tutup jendela untuk mematikan.
setlocal
rem Pindah ke folder aplikasi (folder file ini)
cd /d "%~dp0"
rem Pintu HTTPS di jendela terpisah (meneruskan ke port 8000)
start "SIMRS HTTPS 8443" cmd /k node scripts\https-lokal.mjs 8000
rem Server SIMRS di semua kartu jaringan (127.0.0.1, IP LAN, IP VPN)
php artisan serve --host=0.0.0.0 --port=8000
endlocal
