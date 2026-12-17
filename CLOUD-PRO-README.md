# SmartKos Cloud Club Pro

Basis: SmartKos-Cloud-Source.zip (versi Cloud Club). Patch hanya untuk basis ini; gunakan full source jika masih memakai versi lama. Desain dashboard Cloud Club dipertahankan. Halaman fitur memperoleh header, layout dan komponen sesuai jenis pekerjaan; resource Filament tetap memakai CRUD native Filament agar tidak merusak kontrak dan validasi sebelumnya.

## Pemasangan
1. Backup project dan database. Hentikan server PHP dan Vite.
2. Ekstrak isi patch ke direktori yang memiliki `artisan`, replace file yang sama. Full source tidak menyertakan `.env`, vendor, node_modules, data pengguna atau cache hasil pengujian.
3. Gunakan PHP 8.4+ sesuai composer.lock, Composer, Node 22.12+ sesuai kebutuhan Vite. Aktifkan ext-dom, mbstring, xmlwriter, pdo_sqlite (untuk test), driver PDO database yang dipakai aplikasi, serta seluruh ekstensi yang diwajibkan Composer. Jalankan `composer check-platform-reqs`.
4. Jika belum ada dependensi: `composer install`, `npm ci`. Jangan menjalankan `composer update` untuk sekadar memasang patch.
5. PowerShell: `if (Test-Path public/hot) { Remove-Item public/hot }`.
6. `php artisan optimize:clear`, `php artisan migrate:status`, `php artisan migrate` (hanya bila ada migration lama yang belum diterapkan), `npm run build`, `php artisan serve`. Jangan gunakan migrate:fresh pada data asli. Refresh browser Ctrl+Shift+R.
7. Sebelum produksi: `php artisan test` dengan database SQLite in-memory (periksa konfigurasi testing agar tidak menunjuk database asli). Test MySQL asli pada database staging terpisah, terutama transaksi sewa/pembayaran dan konkurensi. Jalankan build tanpa error.

## Perubahan utama
- Header fitur, ringkasan finansial pastel, transaksi, tagihan, laporan, kanban, kalender mingguan, master-detail belanja, resep, meal planner, stok, chat, profil, halaman sewa, dan explorer mendapat layout/komponen spesifik. Dashboard dan katalog publik tidak digabung kembali.
- Kalender dapat pindah minggu sebelumnya/berikutnya dan kembali ke minggu ini, tetap menampilkan agenda hari ini. Batas offset 104 minggu.
- Panel admin: tema Cloud Club khusus Filament, panel sambutan dengan shortcut nyata, statistik pengajuan sewa dan pembayaran menunggu verifikasi. Mode terang. Widget statistik tidak lagi polling otomatis setiap 5 detik; refresh halaman untuk data terkini. Form dan tabel CRUD tetap menggunakan resource native yang sudah ada, bukan rewrite setiap resource.
- Anggaran: agregasi SUM di database, tanpa memuat semua expense untuk setiap budget. Dashboard: agregasi jumlah harian sebelum mengolah grafik bulanan. Input tahun pengeluaran tidak lagi request setiap ketikan. Tidak ada pengukuran performa produksi, sehingga tidak ada jaminan peningkatan latensi tertentu.
- 3D: skip frame saat di luar viewport/hidden; penggabungan draw pointer per animation frame pada Canvas; readback hint; perlindungan callback context loss dari renderer lama. WebGL tetap menjadi renderer pertama, Canvas sebagai fallback.
- Tidak ada migrasi tambahan atau perubahan metode pembayaran; verifikasi tetap manual.

## QA yang benar-benar dijalankan
- 286 file PHP lolos lint; 84 template Blade dikompilasi lalu lint hasilnya. Seluruh JS di resources/js dan service worker lolos node --check.
- 98 route Laravel terbaca termasuk vendor. Panel admin terdaftar, URL stat Filament berhasil dibuat, dan canAccessPanel untuk user bukan admin menghasilkan false. Ini bukan uji otorisasi HTTP end-to-end.
- CSS baru diparse tanpa error tingkat stylesheet. Preview nyata dari Blade fitur anggaran dan kalender memakai fixture (data contoh), aset CSS build lama, shell simulasi, tanpa Livewire aktif. Lebar 320, 390, 768, 1024 dan 1440 px: scrollWidth sama dengan viewport untuk keduanya. Belum menguji semua fitur pada setiap viewport.
- Chromium: JS asli dan Three.js dari ZIP awal dimuat lewat Blob modules. WebGL gagal membuat konteks; fallback otomatis berhasil. Mode ringan langsung juga berhasil. Tes: overview, pilih kamar, dollhouse, reset, dispose. Screenshot aktual dari Canvas. Belum tes WebGL full, berjalan dalam kamar, atau UI katalog melalui sesi Laravel.
- `php artisan test`: PHPUnit tidak dapat mulai karena ext-dom, mbstring dan xmlwriter tidak tersedia. `php artisan migrate` dengan SQLite :memory: gagal could not find driver (PDO driver kosong). Tidak ada test database yang berhasil dijalankan. Jangan anggap hasil lint sebagai lulus test transaksi.
- `npm run build`: vite tidak ditemukan, npm registry EAI_AGAIN dan tidak tersedia native dependencies Linux; ZIP awal membawa node_modules untuk Windows. Build baru belum berhasil. Wajib build di mesin lokal sebelum mencoba patch karena JS 3D berubah.
- Tes tambahan CloudProTest.php menguji agregasi anggaran dan navigasi kalender serta isolasi user; UserPagesSmokeTest ditambah reports dan demo. Belum dijalankan karena blocker di atas.

## Checklist uji lokal sebelum digunakan orang lain
- `php artisan test` (semua unit/feature, bukan database asli).
- Login/logout, register, profil/avatar, akun baru tanpa data dan akun berisi data.
- CRUD anggaran, pengeluaran lintas periode, tagihan pribadi, laporan ekspor PDF/Excel, tugas berulang, jadwal lintas minggu, pengingat, resep, menu mingguan, stok, belanja, KostBot.
- Katalog publik dan demo; WebGL gedung, pilih kamar, masuk, kembali, zoom dan fallback pada perangkat tanpa WebGL.
- Akun admin/nonadmin, persetujuan sewa, verifikasi pembayaran, duplikasi transaksi, pembatalan, tutup sewa, akses antar pengguna.
- Tes koneksi AI/email pada konfigurasi development atau sandbox yang aman. Jangan masukkan API key atau data akun nyata ke ZIP.
