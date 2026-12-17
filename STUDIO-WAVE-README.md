# SmartKos Studio Wave

Basis: Cloud Club Studio GlowSource (GlowPatch). Patch incremental, not cumulative from older versions.

## Perubahan
- Kartu akun: nama depan satu baris (nama lengkap tetap tersedia via title/label dan halaman profil), avatar 36px, ikon keluar terpisah dengan accessible label. Kartu tidak lagi memaksa nama panjang terbungkus.
- Landing: layout editorial dua panel, ilustrasi rumah dengan orbit dan grid Y2K, pencarian publik, tiga langkah dengan tautan nyata, feature bento. Tidak menambah dependensi frontend. Semua gambar adalah aset lokal yang sudah ada.
- Tema bersama: kontrol kembali, permukaan dan tab fitur; cache stylesheet dan service worker dinaikkan. Dashboard mempertahankan komposisi Cloud Club.
- Dashboard: hanya 4 jadwal dan 3 stok menipis dimuat untuk preview; jumlah lengkap dihitung terpisah; agregasi tagihan pribadi menjadi satu query. Tidak ada benchmark server produksi.
- Belanja: jumlah barang memakai withCount, event perubahan barang me-refresh komponen daftar. Opsi bahan hanya diambil saat modal terbuka. Tautan dari menu mingguan ke daftar yang dihasilkan; daftar lintas akun tidak boleh dipilih.
- Menu mingguan: perubahan lewat MealPlanner dilindungi transaksi dan lock per pengguna pada database yang mendukung row locks. Stok dikelompokkan di SQL; stok kedaluwarsa tidak dihitung. Nama daftar baru memuat tahun; daftar lama tidak dihapus/dimigrasikan. Saat bahan sudah dicentang dibeli, generator tidak menimpanya atau membuat duplikat, melainkan meminta pemeriksaan manual. Daftar yang dibuat tidak otomatis menyinkronkan perubahan menu berikutnya atau memasukkan pembelian ke stok; pengguna harus merekonsiliasi stok.
- KostBot: pertanyaan daftar belanja membaca maksimal 5 daftar aktif milik pengguna. Menu hari ini/besok/lusa dan pertanyaan lanjutan ditangani lokal; ringkasan menu mingguan tidak salah dianggap menu hari ini. Tidak mengubah integrasi pembayaran nyata atau mengklaim API AI diuji.

## Pasang pada Cloud Club Studio Glow
Backup source/database. Ekstrak patch ke folder yang berisi artisan, replace file. Jalankan `php artisan optimize:clear`, `php artisan serve`, lalu Ctrl+Shift+R. Tidak ada migrasi baru, perubahan .env, atau dependensi tambahan. Untuk instalasi full source yang belum mempunyai dependensi/aset, gunakan `composer install`, konfigurasi .env sendiri, `npm ci`, `npm run build`. Jangan menyalin .env contoh di atas .env yang sudah berjalan.

## QA aktual
- Lint 210 file PHP app/tests, kompilasi dan lint 84 template Blade, 98 route terdaftar. Service worker lolos node --check.
- `php scripts/check-kostbot.php`: 39/39 skenario logika intent/parser lulus, menggunakan vendor lokal dari project awal.
- Chromium: preview Blade dengan data contoh dan CSS build sebelumnya, 320, 390, 768, 1024, 1280, 1440 px untuk dashboard dan landing; 12/12 tidak overflow horizontal. Nama depan Muhammad satu baris, lebar teks 99px pada desktop. Preview tidak menguji interaksi Livewire, data aktual, atau submit form. Sidebar drawer mobile belum diuji secara interaktif.
- PHPUnit dicoba dengan filter MealPlannerTest, terhenti karena ekstensi dom, mbstring, xmlwriter tidak ada. PDO::getAvailableDrivers() kosong. Tes StudioWaveTest dan penambahan MealPlannerTest belum dijalankan. Jalankan `php artisan test` di database testing terpisah dengan ekstensi lengkap.
- Build Vite baru, WebGL, API AI eksternal, verifikasi pembayaran, dan benchmark produksi tidak diuji ulang. Tidak ada perubahan JS 3D atau bundle Vite pada versi ini. Tidak ada jaminan bebas bug.
