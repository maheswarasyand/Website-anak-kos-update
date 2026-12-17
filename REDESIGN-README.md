# SmartKos — Desktop Club (Y2K / Neo-brutalism)

## Pasang patch kumulatif
1. Backup folder project dan database. Jangan menyalin `.env` dari project lain.
2. Hentikan server Laravel dan Vite (Ctrl+C). Ekstrak seluruh ZIP patch ke folder Laravel yang berisi `artisan`, lalu timpa file yang sama. Patch kumulatif berisi perubahan dari project awal dan Blueframe.
3. Jalankan di PowerShell:

```powershell
if (Test-Path public/hot) { Remove-Item public/hot }
php artisan optimize:clear
php artisan migrate
npm install
npm run build
php artisan serve
```

Gunakan terminal terpisah untuk pekerjaan lain; jangan menjalankan Vite dev saat menguji hasil build jika pernah terjadi refresh loop. Jangan gunakan migrate:fresh/reset/rollback atau db:seed di database pengguna. Tiga tabel baru: rentals, rental_invoices, rental_payment_reports. Database lama tidak direset. Penghapusan user/kamar yang memiliki riwayat sewa akan dibatasi oleh foreign key agar riwayat tidak hilang. Admin harus mengakhiri sewa melalui Kelola sewa, bukan mengubah kamar aktif menjadi tersedia langsung.

Untuk full source baru, siapkan konfigurasi .env sendiri, APP_KEY, database development, `composer install`, dan dependency npm. Jalankan migration; tidak perlu salin database lama atau rahasia ke ZIP ini. Full source tidak menyertakan vendor/node_modules/build/.env/cache/log/data pribadi.

## Rute utama
- `/`: landing dengan pencarian publik (lokasi dan harga).
- `/dashboard`: workspace dengan keuangan, hunian, agenda, dan menu harian.
- `/kamar-3d`: katalog; pilih kamar dan Ajukan sewa (login dibutuhkan).
- `/demo-kos-3d`: demo gedung/interior ilustratif yang tidak memerlukan database kos. Mode first-person membutuhkan WebGL; fallback Canvas tetap tersedia dari Metro.
- `/sewa`: pengajuan, tagihan, laporan dan riwayat verifikasi milik pengguna.
- `/kelola-sewa`: admin saja, juga tersedia lewat menu akun Filament dan sidebar aplikasi.

## Alur sewa dan pembayaran (manual, bukan payment gateway)
- User memilih kamar tersedia di listing aktif dengan harga positif, lalu mengisi rencana tanggal masuk. Harga diambil dari database dan disimpan pada pengajuan, bukan dari browser.
- Status pending tidak mengunci kamar. Admin menyetujui/menolak pengajuan; saat setuju, ketersediaan/harga/tanggal diperiksa kembali. Persetujuan langsung mengunci ketersediaan (terisi) dan menerbitkan invoice pertama. Jika kamar sudah terisi atau harga/tanggal berubah, persetujuan ditolak. User dapat membatalkan pengajuan pending.
- Admin dapat menerbitkan invoice untuk periode bulan berikutnya hingga bulan depan. Invoice tidak dijadwalkan otomatis, dan setiap periode unik per sewa.
- Pembayaran dilakukan di luar aplikasi melalui kesepakatan resmi antara pihak terkait. SmartKos tidak mengirim uang, tidak menampilkan nomor rekening palsu, tidak meminta data kartu/OTP/PIN. User melaporkan referensi transaksi dan tanggal setelah pembayaran. Admin harus memverifikasi kecocokan jumlah, penerima dan referensi melalui sistem resmi penyedia pembayaran, termasuk memastikan transaksi tidak dipakai dua kali; aplikasi belum dapat memvalidasi mutasi otomatis. Laporan ditolak dengan alasan, atau disetujui sehingga invoice lunas. Audit laporan disimpan. User hanya melihat sewa/invoice sendiri.
- Admin menutup sewa setelah semua invoice lunas; kamar tersedia kembali. Tidak ada perhitungan deposit, prorata, denda, refund, e-sign kontrak atau pembatalan sewa aktif oleh penyewa otomatis. Penanganan perselisihan dilakukan di luar aplikasi.
- Tagihan pribadi yang sudah ada tetap terpisah dari invoice sewa; tidak otomatis memasukkan invoice ke pengeluaran supaya tidak menduplikasi transaksi.
- Listing seeder yang dikenali sebagai data contoh tidak bisa disewa. Model demo juga tidak dapat dipesan. Untuk menguji alur secara lokal, gunakan database testing terpisah dengan fixture dari RentalWorkspaceTest; jangan membuat listing palsu yang dapat dipesan di lingkungan produksi, dan jangan melakukan transfer sungguhan untuk tes. Admin produksi perlu memverifikasi listing dan pihak pengelola sebelum persetujuan. Payment gateway resmi, webhook terverifikasi, rekonsiliasi otomatis, perlindungan data dan audit operasional produksi belum diimplementasikan.

## Pemeriksaan
- Sembilan rute sewa terdaftar melalui Laravel route:list.
- 14 template Blade terkait dikompilasi menggunakan compiler Laravel asli dan lulus php -l; kelas PHP baru juga lulus php -l.
- Preview menggunakan markup Blade yang dirender dengan data contoh, CSS aktual dan aset CSS build dari ZIP awal; topbar dashboard pada preview disederhanakan dan aksi Livewire tidak aktif di preview. Chromium menguji lebar 320/390/768/1024/1280/1440 px; tidak ada overflow horizontal pada preview dashboard dan landing. Hover launcher berubah dan reduced motion menghentikan transformasi.
- `php artisan test --filter=RentalWorkspaceTest` menyiapkan skenario pemilik data, admin, persaingan persetujuan, verifikasi pembayaran dan larangan listing contoh. Jalankan hanya pada database testing yang terisolasi. Tes belum berjalan di lingkungan pembuat ZIP karena ekstensi PHP DOM, mbstring, xmlwriter, dan driver SQLite tidak tersedia. Build Vite/Livewire lengkap dan WebGL belum diuji ulang. Tidak ada klaim bebas bug atau siap memproses uang sungguhan.

## Desain
Sistem jendela dengan heading semantik, bukan jendela mengambang/drag yang menutupi konten. Palet navy/cobalt/cyan/silver sesuai logo, ilustrasi perangkat retro custom SVG, border tegas, offset shadow, hover per jenis komponen, focus keyboard, reduced motion. Dashboard, landing dan halaman sewa memiliki layout khusus; halaman fitur lain memakai sistem gaya bersama, bukan desain individual baru. Panel Filament tetap memakai UI aslinya dengan akses admin sewa baru.
