# SmartKos — Cloud Club Studio

Basis: Cloud Glow (bukan patch kumulatif dari versi sebelum Cloud Glow).

## Pasang
1. Backup source dan database. Ekstrak patch ke root project yang berisi `artisan`.
2. Jalankan `php artisan optimize:clear`. Jika dependensi belum tersedia, jalankan `composer install` dan `composer check-platform-reqs`.
3. Jalankan `npm ci` dan `npm run build` agar utility Tailwind Blade terbaru ikut dibangun. Jangan menjalankan Vite dev bersama server aset produksi saat mendiagnosis reload loop. Hapus public/hot jika file tersebut tersisa dari server Vite yang sudah berhenti.
4. `php artisan serve`, lalu Ctrl+Shift+R. Tidak ada migration baru. Untuk fresh install, gunakan konfigurasi database sendiri dan `php artisan migrate` sesuai panduan Laravel; jangan gunakan migrate:fresh pada data pengguna.

## Desain
Landing page ditulis ulang; pencarian publik dan demo 3D tetap berfungsi melalui route yang ada. Dashboard mengikuti Cloud Club dengan kartu lebih lembut, sidebar profil berlabel jelas, ilustrasi rumah dan kalender, serta tema bersama untuk fitur dan admin. Border input/focus sengaja tetap ada untuk aksesibilitas. Tidak ada dependensi JS baru. Preview dibuat dari Blade + data contoh + CSS build lama; bukan screenshot transaksi database langsung. Panel admin menerima CSS baru, belum diuji dalam browser login admin. Halaman fitur lain menggunakan layer CSS bersama, tidak semua resource ditulis ulang.

## Backend dan KostBot
- Intent lokal memisahkan makanan, menu, tugas, pengingat, keuangan, jadwal, tagihan pribadi dan sewa. Follow-up jadwal besok/lusa dapat memakai konteks pertanyaan sebelumnya. Pertanyaan tidak dikenal meminta klarifikasi atau memakai model eksternal jika dikonfigurasi.
- Tanggal 29–31 tidak lagi dipaksa menjadi 28; parser mencari tanggal valid berikutnya. Waktu tidak valid ditolak; pengeluaran di luar hari ini/kemarin diarahkan ke formulir agar tidak salah periode.
- Chat penuh dan widget memakai ChatExchange, satu lock per akun dan batas 20 pesan/menit. Lock mencegah request paralel tetapi tidak menjamin idempotensi untuk semua retry berurutan. Cache store perlu mendukung atomic locks (konfigurasi Laravel database, Redis, file, atau array untuk pengujian).
- Perintah pelunasan pribadi dibuat eksplisit: `lunasi tagihan ...` atau `tagihan ... sudah lunas`. Ini hanya memperbarui catatan pribadi, tidak mengirim uang. Nama ambigu tidak otomatis dipilih. Invoice sewa tetap diverifikasi melalui modul penyewaan.
- Riwayat chat penuh mengambil 40 pesan terakhir dan bisa memuat pesan lama. Agregasi InsightService menggunakan SUM/GROUP BY, bukan memuat setiap pengeluaran. Tidak ada pengukuran latensi produksi.
- API Anthropic tetap menggunakan konfigurasi server yang sudah ada (`ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL`). Pastikan model valid untuk akun provider. Jangan meletakkan API key dalam JavaScript, log, atau ZIP. Bila API dikonfigurasi, pertanyaan dan ringkasan akun dikirim ke provider AI; tanpa API jawaban lokal tetap tersedia. Model eksternal belum diuji dengan kredensial sungguhan. Konteks lokal tidak menjamin semua bahasa bebas salah.

## Uji
- `php scripts/check-kostbot.php`: 34 skenario klasifikasi intent, tanggal, nominal; lulus di lingkungan penyusunan.
- `php artisan test --filter=ClubStudioTest`: tes regresi Livewire, kepemilikan data, lock dan validasi. Jalankan setelah driver database testing tersedia.
- `php artisan test`: tes seluruh fitur. Gunakan database testing terpisah; phpunit.xml mengatur SQLite :memory:.
- 288 file PHP dalam app/routes/database/config/tests/scripts diperiksa dengan php -l; 84 Blade dikompilasi dan dilint; 98 route terbaca; service worker lolos node --check. Vendor sementara dari ZIP awal hanya dipakai untuk pemeriksaan, tidak dipaketkan.
- 35 pemeriksaan viewport (7 kondisi/halaman × 320, 390, 768, 1024, 1440 px) tidak menunjukkan overflow horizontal. Hover dan reduced motion diuji pada tile dashboard.
- Blocker: PHPUnit memerlukan dom, mbstring, xmlwriter; PDO SQLite tidak tersedia (migration testing gagal). npm ci offline gagal karena tarball tidak ada di cache, sehingga build baru belum bisa dijalankan. Tidak ada tes API sungguhan, WebGL ulang, transaksi database, atau Livewire end-to-end yang berhasil dijalankan. Model 3D tidak diubah.
