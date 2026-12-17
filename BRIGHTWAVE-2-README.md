# SmartKos — Brightwave 2

Paket patch ini adalah perubahan dari SmartKos-Brightwave (versi sebelumnya). Full Source berisi seluruh source Brightwave 2. Jangan ekstrak patch ke instalasi versi yang lebih lama tanpa pembaruan Brightwave terlebih dahulu.

## Pemasangan pada project yang sudah berjalan
1. Backup project dan database. Hentikan server dan npm run dev.
2. Ekstrak semua isi patch langsung ke root Laravel (folder berisi artisan), replace file yang sama.
3. Jika menggunakan PowerShell: `if (Test-Path public/hot) { Remove-Item public/hot }`
4. `php artisan optimize:clear`, `php artisan migrate`, `npm run build`, lalu `php artisan serve`.
   - Tidak ada migration baru di Brightwave 2. Perintah migrate hanya memastikan migration sewa dari Desktop Club sudah terpasang. Jangan gunakan migrate:fresh.
   - Apabila menggunakan full source baru, siapkan dependensi composer/npm dan konfigurasi .env milik sendiri. Jangan menimpa .env atau database lama.
5. Hard refresh browser (Ctrl+Shift+R). Buka /, /dashboard, /sewa, /kamar-3d, /demo-kos-3d.

## Perubahan
- Dashboard baru berbasis grid area, ringkasan anggaran, status kos, tagihan sewa, agenda, shortcut, grafik, KostBot. Tidak menampilkan pencarian kos atau demo 3D.
- Katalog kos menggunakan layout publik untuk tamu maupun pengguna yang telah login. Tombol pengajuan sewa tetap menggunakan login dan route lama. Halaman sewa hanya menawarkan katalog jika belum ada riwayat sewa. Tidak ada perubahan skema database atau mekanisme pembayaran.
- Shared stylesheet smartkos-brightwave.css dan ilustrasi SVG lokal brightwave-orbit.svg. Teks utama bahasa Indonesia; dekorasi editorial terbatas. Satu sistem ikon untuk navigasi dan shortcut.
- Perubahan mobile, fokus keyboard, reduced motion, hover per komponen, dan kontras tema utama. Halaman fitur lama mewarisi tema bersama; bukan redesign individual semua dialog dan Filament.
- Query sewa tetap scoped pada user; jika belum ada sewa aktif, pengajuan pending diprioritaskan.

## Verifikasi
- 17 template Blade dikompilasi dan dilint, route:list berhasil, file PHP yang diubah diperiksa sintaks.
- Preview dari template Blade dengan data contoh (tanpa koneksi DB, tanpa runtime Livewire, CSS build lama sebagai basis) diuji di Chromium pada 320/390/768/1024/1280/1440 px tanpa overflow horizontal. Hover shortcut dan reduced motion diverifikasi; chart terlihat setelah koreksi tinggi grafik. Empty state sewa/anggaran diperiksa pada 320 px.
- PHPUnit tidak dapat dijalankan karena ekstensi PHP dom, mbstring, xmlwriter serta driver database tidak tersedia pada environment pemeriksaan. Jalankan `php artisan test --filter=BrightwaveWorkspaceTest` dan test lain pada database testing terpisah. Build Vite baru belum dijalankan di environment ini. WebGL dan pembayaran tidak diuji ulang end-to-end. Pembayaran masih verifikasi manual, bukan payment gateway.
