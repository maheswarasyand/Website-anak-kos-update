# SmartKos FM / Remix — pembaruan dari Daily Orbit

Patch ini hanya untuk source Daily Orbit. Backup project dan database sebelum menyalin file.
Ekstrak patch di direktori Laravel yang berisi artisan. Tidak ada perubahan migration atau .env.

## Menjalankan di PowerShell

```powershell
if (Test-Path public/hot) { Remove-Item public/hot }
php artisan optimize:clear
php artisan migrate:status
npm run build
php artisan serve
```

`npm run build` membutuhkan dependensi JS yang sudah terpasang. Jika belum, `npm ci` terlebih dahulu. Jika tabel sewa dari Desktop Club belum ada, backup database lalu `php artisan migrate` (jangan migrate:fresh).
Full source tidak menyertakan vendor, node_modules, .env, database lokal, log, atau cache runtime. Instal dependensi melalui composer install dan npm ci; untuk instalasi baru gunakan .env.example, konfigurasi database baru, dan buat APP_KEY. Jangan membuat ulang APP_KEY pada project yang sudah berjalan.

## Perubahan
- Dashboard dengan layout editorial responsif, strip prioritas berisi data akun, app station 12 pintasan, hero chrome dan CD, ringkasan sewa, grafik, KostBot dan stok menipis. Katalog dan demo 3D tetap di area publik.
- Pengingat yang waktunya sudah lewat tetap muncul hingga selesai; tombol dashboard hanya dapat menyelesaikan pengingat milik akun aktif.
- Form pengeluaran membawa periode anggaran yang dipilih dan menetapkan tanggal awal sesuai periode. Validasi nominal sesuai kapasitas kolom database.
- Edit anggaran menolak periode duplikat yang sudah ada; tidak menambahkan constraint database baru.
- Validasi batas kuantitas stok dan belanja, penanganan input opsional.
- Konsistensi urutan lock pada laporan/verifikasi pembayaran sewa (rental sebelum invoice). Pembayaran tetap manual, tidak ada gateway.
- Service worker cache versi baru dan respons offline cadangan.
- Link KostBot pada katalog publik sudah mengarah ke halaman chat pada Daily Orbit, jadi dipertahankan.

## Verifikasi yang dilakukan di lingkungan pengujian
- 282 file PHP lint, 82 template Blade dikompilasi dan lint, 81 rute terdaftar. Dependensi PHP diambil dari vendor ZIP asli hanya untuk pemeriksaan ini.
- JavaScript resources dan service worker lolos node --check.
- Preview dashboard dari render Blade dengan data contoh dan shell/header serta utility CSS yang disederhanakan. Chromium: lebar 320,390,768,1024,1280,1440; akun berisi data dan kosong tanpa overflow horizontal pada preview tersebut. Hover dan reduced motion diperiksa.
- Tidak menjalankan tes PHPUnit karena ekstensi dom, mbstring, xmlwriter dan driver PDO database tidak tersedia. Build Vite, database, WebGL, email dan API AI belum diuji ulang. Preview bukan sesi aplikasi end-to-end.

## Uji di komputer pengembang sebelum produksi
Pastikan phpunit.xml menunjuk database testing SQLite in-memory dan tidak ada override ke database asli. Kemudian:

```bash
php artisan test --filter=RemixRegressionTest
php artisan test --filter=RentalWorkspaceTest
php artisan test --filter=BrightwaveWorkspaceTest
php artisan test
```

Periksa dengan akun baru dan akun berisi data: login/register, pengeluaran bulan lampau, anggaran, tagihan, laporan, tugas, pengingat, jadwal, persediaan, belanja, resep/menu mingguan, KostBot, profil, katalog/3D (termasuk fallback), pengajuan sewa, invoice, verifikasi manual oleh admin, logout dan akses data antar akun. Jalankan dengan database pengujian terpisah. Tes yang gagal perlu ditangani sebelum deployment; tidak ada klaim bebas bug.
