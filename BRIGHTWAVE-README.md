# SmartKos Brightwave 2.1 — satu identitas visual

Patch ini incremental untuk SmartKos-Brightwave sebelumnya. Jika masih menggunakan Desktop Club atau versi lebih lama, gunakan full source baru atau pasang patch versi yang terlewat berurutan. Backup project dan database terlebih dahulu. Ekstrak patch ke folder yang memiliki artisan, replace file. Tidak ada migrasi baru pada versi 2.1; migrasi modul sewa dari Desktop Club tetap wajib jika belum diterapkan.

PowerShell:
```
if (Test-Path public/hot) { Remove-Item public/hot }
php artisan optimize:clear
php artisan migrate
npm run build
php artisan serve
```
Jangan jalankan npm run dev bersamaan saat menguji hasil build. Gunakan Ctrl+Shift+R untuk refresh aset. Full source tidak membawa .env, vendor, node_modules, build, atau data pengguna. Untuk instalasi baru, siapkan .env dan APP_KEY, composer install, npm install, database dan migrate.

## Perubahan
- Hero, ilustrasi orbital SVG lokal, typography, palet navy/cobalt/cyan, shadow, border, ikon dan interaksi bersama antara landing, dashboard, login dan area publik.
- Dashboard dua kolom menggunakan data pengguna: anggaran, agenda, sewa, tagihan. Tidak ada modul cari kos atau demo 3D di dashboard, sidebar maupun pencarian internal. Logo di sidebar menuju landing page.
- Katalog /kamar-3d dan /demo-kos-3d menggunakan layout publik meski pengguna login. Pengajuan sewa tetap membutuhkan akun. Status sewa dan pembayaran di /sewa. Pembayaran manual, bukan payment gateway.
- Halaman fitur lain mengikuti gaya bersama; belum semua layout/ikon internal dirombak satu per satu. Panel Filament tidak berubah.

## Verifikasi
- 17 template Blade dikompilasi dengan Laravel asli dan diperiksa php -l; Dashboard.php dan test baru lulus php -l. Route list berhasil (81 rute).
- Preview Blade dengan data contoh, CSS aktual, aset build sebelumnya, tanpa menjalankan interaksi Livewire atau database. Chromium: lebar 320, 390, 768, 1024, 1280, 1440 tanpa overflow dashboard dan landing; hover launcher dan reduced motion diuji.
- BrightwaveWorkspaceTest dan TopbarSearchTest disertakan. PHPUnit belum bisa dijalankan karena ekstensi PHP DOM, mbstring, xmlwriter dan driver DB tidak tersedia. Build Vite dan 3D tidak diuji ulang. Jalankan tes pada database testing terpisah, bukan database asli.
