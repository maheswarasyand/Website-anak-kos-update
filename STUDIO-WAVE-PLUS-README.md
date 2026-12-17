# SmartKos — Studio Wave Plus

Basis: SmartKos-StudioWave-Source.zip. Patch ini incremental dari Studio Wave, bukan patch kumulatif dari versi lama.

## Apa yang berubah
- Belanja ke stok: centang barang dibeli, kemudian pilih Simpan ke stok. Pastikan barang belum dicatat manual. Bahan harus terdaftar, jumlah positif, satuan sama dengan satuan bahan. Tidak mengonversi kg/gram otomatis. Transaksi database memeriksa kepemilikan dan mengunci baris user/daftar/item; `stock_added_at` mencegah impor kedua atas barang yang sama. Stok dibuat sebagai lot baru (tanggal kedaluwarsa belum diisi), sehingga tidak merusak tanggal lot lama. Isi kedaluwarsa dan batas minimum pada menu Stok bahan. Barang yang telah diimpor tidak dapat diubah/dicentang ulang dari belanja; koreksi stok pada menu Stok bahan. Menghapus seluruh daftar tidak menghapus stok yang sudah disimpan. Barang lama yang sudah dicentang belum otomatis diimpor.
- Resep: stok yang kedaluwarsa tidak diperhitungkan; agregasi SUM dan GROUP BY di database. Penambahan bahan kurang diserialisasi per pengguna dan memberi tautan ke daftar yang dihasilkan. Barang yang sudah ada tidak ditimpa otomatis. Menu mingguan tetap memakai stok tidak kedaluwarsa dan generator daftar belanja dari versi sebelumnya. Tidak ada pengurangan stok otomatis ketika memasak.
- Form persediaan: opsi bahan hanya dibaca saat modal dibuka.
- Sewa: formulir admin menyertakan ID invoice terakhir; server memeriksa ulang setelah memperoleh lock. Pengiriman ulang formulir lama tidak membuat invoice periode tambahan. Pembayaran tetap verifikasi manual; tidak ada transfer uang, QRIS atau gateway baru. Tidak otomatis memasukkan invoice sewa ke pengeluaran pribadi.
- KostBot: konteks pertanyaan tanggal relatif berurutan dipertahankan sampai topik berubah; pertanyaan tanggal spesifik di luar cakupan lokal tidak disamakan dengan hari ini. Ringkasan akun yang dikenali diprioritaskan dari data lokal. Pertanyaan ambigu tetap perlu klarifikasi; API eksternal belum diverifikasi.
- UI: grid kartu akun stabil dengan kolom logout 44px, nama depan konsisten pada topbar dan sidebar, landing editorial dan alur dapur baru, panel belanja responsif, cache stylesheet dan service worker diperbarui. Layout dashboard Cloud Club, seluruh route publik 3D, dan desain bersama dipertahankan. Tidak ada library frontend baru; halaman admin dan fitur lama tidak ditulis ulang satu per satu.

## Pasang pada Studio Wave
1. Backup kode dan database. Hentikan server dev. Ekstrak patch ke folder berisi `artisan`, replace file yang sama. Jangan menimpa `.env`.
2. `php artisan optimize:clear`
3. `php artisan migrate` (wajib: kolom nullable `stock_added_at` pada `shopping_items`; tidak menghapus data lama).
4. `php artisan serve`, lalu Ctrl+Shift+R. Jika memakai build Vite lama yang sudah bekerja, tidak perlu build ulang untuk patch PHP/Blade/CSS publik ini. Full source baru: pasang dependensi dengan `composer install`, `npm ci`, `npm run build`, atur .env dan database terlebih dahulu.
5. Untuk tes gunakan database testing terpisah (phpunit.xml menggunakan SQLite :memory:, pastikan tidak mengarah ke database asli). `php scripts/check-kostbot.php`; `php artisan test --filter=StudioWavePlusTest`; `php artisan test --filter=RentalWorkspaceTest`; lalu `php artisan test`.

## QA aktual
- Lint 239 file PHP pada app, tests, migration. Seluruh 84 template Blade dikompilasi dan lint; 98 route Laravel terbaca dengan dependensi PHP lokal dari source sebelumnya. Node syntax check service worker berhasil.
- `php scripts/check-kostbot.php`: 43/43 lulus (logika intent, tanggal, nominal, follow-up). Bukan tes jawaban API eksternal.
- Chromium: preview landing dan dashboard menggunakan Blade asli, data contoh, aset build lama serta shell dashboard sederhana. 12 kombinasi halaman/lebar 320,390,768,1024,1280,1440; tidak ada overflow horizontal. Nama depan contoh Muhammad muat pada desktop. Bukan sesi Livewire langsung.
- PHPUnit dicoba, gagal sebelum tes berjalan karena dom, mbstring, xmlwriter tidak tersedia. PDO::getAvailableDrivers() kosong. Tes regresi `StudioWavePlusTest` dan tambahan `RentalWorkspaceTest` belum dapat dieksekusi. Perlu PHP dengan driver database, ekstensi yang sesuai composer, dan konfigurasi testing.
- Build Vite baru, WebGL, API AI nyata, pembayaran end-to-end, dan performa produksi belum diuji ulang. Tidak ada jaminan seluruh fitur bebas bug atau peningkatan kecepatan terukur. File preview, vendor, build, cache, log, dan data pengguna tidak ditambahkan ke paket.
