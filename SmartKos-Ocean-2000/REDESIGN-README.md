# SmartKos — Ocean 2000 (Y2K UI)

Redesign frontend dari website-anak-kos-update. Tema: navy, ocean blue, cyan, teal, aksen oranye. Light mode; panel retro-tech, detail chrome, grid halus, aksen grafis orbit, ikon dan tombol berlapis. Tidak ada perubahan controller, database, route, atau logika Livewire.

## Cara paling mudah: gunakan ZIP patch di project lama
1. Backup project lama. Ekstrak ZIP patch ke folder sementara.
2. Salin folder `resources` dan `public` dari patch ke folder project lama (folder yang berisi `artisan`), pilih Replace/Merge hanya untuk file dengan nama yang sama. Jangan hapus isi folder yang sudah ada.
3. Pertahankan `.env`, database, folder `vendor`, `node_modules`, dan `storage` lama. Patch tidak memuat file-file tersebut.
4. Jalankan `php artisan optimize:clear`. Jika menggunakan Vite dev server, jalankan `npm run dev` di terminal terpisah. Jika memakai hasil build, hentikan Vite dev server, hapus file `public/hot` yang tertinggal (jika ada), lalu jalankan `npm run build`.
5. Jalankan `php artisan serve` seperti biasa. Refresh halaman. CSS tambahan dimuat melalui layout Laravel dan tidak menambah library baru.

## Jika memakai ZIP source project penuh
ZIP source sudah dibersihkan dari `.env`, `.git`, dependensi, file build, log, cache, avatar, dan data runtime. Jangan gunakan untuk menimpa project lama secara membabi buta. Untuk migrasi dari project lama, salin `.env` lama secara lokal dan pertahankan database serta `storage/app/public` lama jika ingin memakai data yang sama. Untuk instalasi baru, salin `.env.example` menjadi `.env` dan atur database sesuai komputer sendiri.

- `composer install`
- `npm ci`
- `npm run build`
- `php artisan key:generate` (HANYA untuk instalasi baru; jangan mengganti APP_KEY aplikasi lama)
- `php artisan storage:link` (jika link belum ada)
- `php artisan filament:assets` (untuk aset admin)
- `php artisan migrate` (hanya setelah memeriksa DB target dan backup; tidak perlu untuk database lama yang sudah sesuai)
- `php artisan optimize:clear`
- `php artisan serve`

## Perubahan
- Dashboard: ringkasan sisa anggaran, pengeluaran, progres dan kondisi anggaran kosong; CTA sesuai ada/tidaknya anggaran; agenda, tugas dan stok; akses cepat; KostBot; chart dan daftar asli tetap ada.
- Sidebar floating pada desktop, navigasi bawah di HP (Beranda, Keuangan, Jadwal, KostBot, Menu); penanda kelompok aktif.
- Header pencarian/notifikasi yang lebih responsif, ukuran tombol, kartu, input, landing page dan login/register dengan warna baru.
- Seluruh halaman pengguna yang memakai layout app mendapat tema baru; halaman spesifik seperti resep, kamar 3D dan laporan mempertahankan struktur lama. Panel admin Filament tidak didesain ulang. Dark mode belum ditambahkan.

## Pemeriksaan
Referensi route statis, parsing stylesheet, serta preview Chromium 1440 × 1000 dan 390 × 844 diperiksa. Preview HTML memakai markup dashboard dan CSS proyek dengan data contoh, bukan aplikasi Laravel yang berjalan. Uji Laravel/Livewire dan database end-to-end belum dijalankan; environment ini tidak mempunyai Composer serta beberapa ekstensi PHP yang dibutuhkan. Jangan menjalankan migrasi destruktif untuk mencoba desain ini.
