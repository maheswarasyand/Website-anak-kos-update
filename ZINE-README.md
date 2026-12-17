# SmartKos — Zine / Home Mode

Basis: SmartKos Remix. Patch ini hanya untuk versi Remix atau source yang telah memuat semua perubahan Remix. Untuk versi lama gunakan Full Source dan pindahkan konfigurasi lokal secara hati-hati. Jangan menimpa `.env` atau menghapus database.

## Pasang
1. Cadangkan project dan database; hentikan server.
2. Ekstrak seluruh patch ke folder berisi `artisan`; replace file yang sama.
3. Jalankan `php artisan optimize:clear`, `php artisan migrate`, `npm run build`, `php artisan serve`. Hapus file `public/hot` jika masih tertinggal dari dev server Vite. Refresh browser dengan Ctrl+Shift+R. Untuk full source baru, install dependensi (`composer install`, `npm install`), atur `.env` dengan database yang benar; jangan buat APP_KEY baru pada instalasi lama yang sudah memiliki data terenkripsi.
4. Migrasi baru menambahkan `repeat_generated_at` dan `repeat_anchor_day` pada tabel `tasks`; tidak menghapus record lama. Jangan gunakan migrate:fresh pada database pengguna.

## Perubahan
- Dashboard editorial Y2K terang dengan hero SVG chrome, dompet digital, prioritas, agenda dan pengingat, status hunian, direktori fitur, grafik dan transaksi terkini. Akses kos 3D tetap publik; tidak ditambahkan kembali ke dashboard.
- Catat pengeluaran/buat anggaran serta tambah tugas dapat membuka form Livewire langsung dari dashboard. Setelah disimpan, event menyegarkan dashboard.
- Tugas berulang di dashboard, daftar tugas, formulir pengguna, dan formulir admin menggunakan service transaksi. Menyelesaikan tugas berulang menghasilkan satu kejadian berikutnya (hari/minggu/bulan) dengan histori lama dipertahankan. Tugas lama yang terlewat dijadwalkan ke kejadian mendatang. Bulan pendek mempertahankan tanggal jangkar. Membuka kembali tugas lama tidak menggandakan kejadian yang telah dibuat. Tugas lama tanpa tenggat harus dilengkapi dulu; tugas lama yang sudah selesai tidak di-backfill otomatis. Ini bukan scheduler yang menghasilkan tugas saat tenggat lewat tanpa penyelesaian.
- Form pengeluaran memastikan tanggal sesuai periode anggaran. Pilihan periode menyesuaikan tanggal. Kategori historis tetap tersedia saat edit, dan label kategori standar diterjemahkan. Anggaran baru tidak menimpa anggaran periode yang sama; periode berisi pengeluaran tidak dapat digeser dari form pengguna.
- Pelunasan tagihan pribadi mengunci baris tagihan dan menghindari pemrosesan ulang tagihan yang sudah lunas. Batas nominal perintah KostBot diselaraskan dengan form/database. Pembayaran sewa tetap verifikasi manual; tidak ada gateway sungguhan.
- Cache PWA diberi versi baru. Halaman lain menerima beberapa pembaruan kontrol bersama; tidak semua halaman/fitur dirombak individual.

## Verifikasi yang dilakukan
- 82 template Blade berhasil dikompilasi dan dilint menggunakan dependensi PHP dari ZIP awal secara sementara.
- 285 file PHP (app, database, routes, tests, config, bootstrap tanpa cache) lolos php -l. 98 route terdaftar termasuk route vendor. public/sw.js lolos node --check.
- Preview HTML statis dari template dashboard dengan data contoh dan shell/sidebar/topbar/grafik disederhanakan, bukan sesi Laravel live. Chromium pada lebar 320, 390, 768, 1024, 1280, 1440 untuk kondisi berisi data/kosong tidak mengalami overflow horizontal. Hover ikon dan reduced motion diuji.
- `tests/Feature/ZineRegressionTest.php` ditambahkan untuk quick entry, perulangan tugas, validasi periode, anggaran duplikat, dan pembayaran tagihan berulang. Tes ini BELUM dapat dijalankan di environment pembuat: driver PDO tidak tersedia; PHPUnit membutuhkan dom, mbstring, xmlwriter. Jalankan `php artisan test --filter=ZineRegressionTest` dan `php artisan test` setelah memastikan environment testing memakai SQLite :memory: (lihat phpunit.xml) atau database testing terpisah. Jangan arahkan testing ke database produksi.
- Belum terverifikasi: migrasi live, Livewire end-to-end, build Vite, integrasi AI/email, render WebGL, seluruh alur CRUD/sewa/admin. Tidak ada klaim bebas bug.
