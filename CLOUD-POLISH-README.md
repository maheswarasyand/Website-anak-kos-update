# SmartKos Cloud Club — Polish

Pembaruan UI dari Cloud Club Pro. Ekstrak patch ke root Laravel yang berisi artisan, setelah backup. Tidak mengubah database atau aksi backend. Jalankan `php artisan optimize:clear`, kemudian `php artisan serve` dan hard refresh browser (Ctrl+Shift+R). CSS dimuat langsung dari public/css, sehingga patch ini sendiri tidak memerlukan rebuild Vite apabila aset Cloud Pro sudah tersedia. Untuk full source, ikuti instalasi Composer/npm pada README dan konfigurasi .env milik sendiri.

## Perubahan
- Satu skala tipografi untuk dashboard, sidebar, topbar, form, halaman fitur, publik dan admin; label navigasi lebih jelas.
- Ikon SVG bersama untuk tombol menu, pencarian, notifikasi, keluar, tambah, dan arah navigasi. Panah kembali ke katalog diperbaiki.
- Ukuran tombol dan input, fokus keyboard, hover dan reduced motion.
- Dashboard mempertahankan struktur dan ilustrasi rumah Cloud Club, dengan kartu ringkasan sejajar dan grid aplikasi yang lebih sesuai layar HP.

## QA
- 84 template Blade dikompilasi dan diperiksa sintaks PHP menggunakan dependensi lokal yang sudah tersedia dari ZIP awal; provider admin dan template sidebar terakhir juga lolos lint.
- 98 rute terbaca (termasuk vendor).
- Chromium: 20 kombinasi (dashboard contoh data dan kosong, anggaran, kalender; lebar 320, 390, 768, 1024, 1440 px), tidak ada overflow horizontal halaman. Hover ikon diuji dan reduced motion menonaktifkan transformasi.
- Preview adalah render Blade dengan data contoh dan aset build sebelumnya, bukan sesi database/Livewire langsung.
- Tidak ada klaim bahwa seluruh halaman, admin, transaksi, database, WebGL, atau build Vite baru telah diuji end-to-end. Tidak ada perubahan backend transaksi atau viewer 3D.
