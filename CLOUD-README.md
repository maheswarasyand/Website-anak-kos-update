# SmartKos Cloud Club

Basis: SmartKos-GenzBoard-Source.zip (versi sebelumnya). Patch juga dapat diterapkan ke POP karena seluruh file UI GenZBoard yang berubah digantikan.

## Pemasangan
1. Cadangkan project dan database. Hentikan server.
2. Ekstrak patch di direktori yang berisi `artisan`, timpa file yang sama.
3. Jalankan `php artisan optimize:clear`, `npm run build`, lalu `php artisan serve`. Jika Vite dev server tidak berjalan tetapi `public/hot` masih ada, hapus file itu dahulu. Refresh browser dengan Ctrl+Shift+R.
4. Tidak ada migrasi baru; bila migrasi dari versi ZINE dan DesktopClub belum dijalankan, gunakan `php artisan migrate` setelah backup (jangan gunakan migrate:fresh).

Full source tidak memuat .env, vendor, node_modules, atau database pengguna. Untuk pemasangan baru gunakan konfigurasi Laravel lokal dan dependensi yang sesuai composer.lock/package-lock.json. Jangan menimpa .env atau database project lama.

## Perubahan
- Dashboard: tiga kartu ringkasan, delapan shortcut, empat fitur tambahan dalam menu disclosure, panel hunian, jadwal, pengingat, keuangan, tugas, stok, transaksi, KostBot.
- Ilustrasi SVG rumah dan kalender lokal. Tidak ada layanan gambar eksternal.
- Sidebar, topbar, layout umum, landing, auth, dan katalog memakai sistem tema bersama. Halaman fitur memakai layout dan komponen lama yang diselaraskan, tidak ditulis ulang satu per satu. Admin Filament tidak diretheme.
- Data dan aksi Livewire yang sudah ada dipertahankan. Cari kos dan demo 3D tetap di area publik. Pembayaran tetap melalui verifikasi manual.
- Cache service worker mendapat versi baru.

## Validasi
- 7 Blade yang diubah dikompilasi dengan Blade compiler Laravel dan lolos PHP lint.
- 81 rute non-vendor terbaca, service worker lolos node --check.
- Preview dashboard dari Blade asli dengan data contoh (form Livewire tidak dirender; menggunakan aset utility dari build awal). Akun kosong/berisi data, 320/390/768/1024/1280/1440 px: scrollWidth sama dengan viewport. Hover ikon dan reduced motion diperiksa.
- Belum menjalankan database, Livewire end-to-end, build Vite versi baru, WebGL, dan PHPUnit (driver PDO dan ekstensi dom/mbstring/xmlwriter tidak tersedia). Preview bukan bukti semua fitur bekerja. Uji di environment lokal sebelum deployment.
