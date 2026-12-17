# SmartKos — Studio Tour

Basis: `SmartKos-StudioWaveNext-Source.zip`. Patch incremental untuk Studio Wave Next. Tidak ada perubahan skema database, dependensi baru, atau payment gateway.

## Backend
- Dashboard: pengeluaran 6 bulan kembali diagregasi per tanggal oleh database (`SUM` / `GROUP BY`), bukan memuat seluruh transaksi. Rentang dimulai dari awal bulan sebelum mengurangi 5 bulan, sehingga tanggal 29–31 tidak melompati bulan pertama. Preview pengingat hanya mengambil 3 baris yang dipakai. Data tetap dibatasi menurut user.
- Katalog: hilangkan query COUNT yang redundan (total berasal dari daftar ringkasan yang sudah diambil); hanya kunci fasilitas resmi diterima; batasi teks pencarian 100 karakter; harga minimum sekarang mengikuti filter kamar yang sama; tautan `?kos=...` pada request GET memilih halaman yang memuat properti tersebut; halaman di luar rentang dikoreksi. Ranking jarak masih mengurutkan ringkasan seluruh hasil dalam PHP, bukan pagination jarak SQL penuh. Rumus jarak dilindungi dari pembulatan floating point di titik antipodal.
- Pengajuan sewa: di dalam transaksi dan lock kamar, periksa keberadaan sewa aktif selain memeriksa status kamar, sehingga status kamar yang tidak sinkron tidak memungkinkan pengajuan baru. Mekanisme persetujuan, invoice, verifikasi pembayaran manual, dan pemeriksaan kepemilikan dari versi sebelumnya dipertahankan.
- Tes regresi `StudioTourTest.php`: rentang grafik dan isolasi akun, harga sesuai filter, serta pengajuan terhadap kamar dengan sewa aktif walaupun status kamar keliru.

## Penampil 3D
- Demo publik baru: navigasi lantai, kartu kamar dengan status, harga, ukuran dan fasilitas contoh. Pilihan kamar langsung membuka interior. Gedung, interior, dan masuk virtual dipisahkan; masuk virtual hanya tersedia di WebGL. Mode ringan dan coba WebGL dapat dipilih dari demo.
- Katalog: memilih kamar pada mode 3D menyelaraskan detail dan model; mode denah tidak dipaksa beralih saat renderer selesai memuat. Tombol/indikator dan panel mengikuti tema Cloud Club.
- Model WebGL: palette biru/teal, plinth, trim balkon, cutaway sidewalls pada interior; klik model menuju interior (bukan langsung berjalan), dinding dipulihkan saat keluar. Perbaiki pembatalan pointer agar tidak memilih kamar.
- Renderer Canvas: lantai papan, detail kasur/lemari, karpet, frame arsitektural, label kamar, palet biru/teal, tampilan latar grid. Batasi raster ke 600.000 piksel dan sesuaikan hit-test dengan skala layar. Model bersifat ilustratif, bukan denah terukur atau foto properti asli.
- Cache stylesheet dan service worker diselaraskan. Halaman sewa: perbaiki label langkah dan indikator dropdown; panduan cari kos hanya tampil saat riwayat sewa kosong. Dashboard/landing lainnya dipertahankan.

## QA yang benar-benar dilakukan
- PHP lint: 240 file app, tests dan migrations. Blade: 84 dikompilasi dan lint, 0 gagal. 98 route terbaca dengan vendor lokal sementara. Node syntax check pada tiga modul viewer dan service worker lulus. `php scripts/check-kostbot.php`: 43/43 lulus.
- Chromium: preview dari Blade demo asli, CSS build lama dan modul JS baru (dimuat langsung untuk pengujian). WebGL gagal membuat konteks grafis dan fallback Canvas berhasil. Pilih lantai 2, kamar 201, tampak interior, kembali ke gedung dan interior kembali lulus. Lebar 320, 390, 768, 1024, 1440 px tidak overflow horizontal. Preview bukan sesi Laravel/Livewire end-to-end atau build Vite baru.
- PHPUnit dicoba; berhenti sebelum tes berjalan karena `dom`, `mbstring`, `xmlwriter` tidak tersedia. PDO tidak memiliki driver. Tes regresi baru belum dieksekusi. WebGL first-person, interaksi katalog Livewire dengan database nyata, API AI eksternal, performa produksi dan build Vite baru belum terverifikasi. Tidak ada jaminan aplikasi bebas bug; kecepatan belum diukur.

## Instalasi
1. Backup project dan database, stop server dev. Ekstrak isi patch langsung ke folder yang berisi `artisan`, replace file yang sama.
2. `php artisan optimize:clear`
3. `npm ci` jika dependensi belum terpasang atau perlu diselaraskan dengan lockfile.
4. `npm run build` **wajib** untuk perubahan JS 3D. Hapus `public/hot` jika memakai build produksi alih-alih Vite dev server.
5. `php artisan serve`. Hard refresh browser; jika PWA masih memakai aset lama, hapus cache situs/registrasi service worker lalu muat ulang.
6. Tes: `php scripts/check-kostbot.php`, `php artisan test --filter=StudioTourTest`, `php artisan test --filter=RentalWorkspaceTest`, `php artisan test`. Gunakan database testing terpisah (phpunit.xml mengatur SQLite :memory:; pastikan tidak mengarah ke database asli).

Tidak ada migrasi baru di patch ini. Pastikan migrasi dari Studio Wave Plus sebelumnya sudah dijalankan. Full source baru membutuhkan `composer install`, `.env` yang benar, `php artisan key:generate` hanya untuk instalasi baru, migrasi dan build Vite. Tidak menyertakan vendor, node_modules, build lama, cache atau data akun.
