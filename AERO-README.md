# SmartKos AERO — Home Desktop

Tema light retro desktop + Frutiger Aero, berdasarkan SmartKos ZINE. Palet navy, biru, cyan dan teal lembut. Katalog kos dan demo 3D tetap di area publik; dashboard penghuni tidak memuat pencarian kos.

## Pasang patch (basis ZINE)
1. Backup project dan database. Hentikan server development.
2. Ekstrak patch ke root Laravel yang berisi `artisan`, replace file yang sama.
3. Jalankan `php artisan optimize:clear`. Bila menggunakan build Vite dan ada `public/hot` sisa server dev, hapus file hot, kemudian jalankan `npm run build` jika belum pernah build atau aset lama. Jalankan `php artisan serve`.
4. Refresh paksa browser (Ctrl+Shift+R). Jika PWA masih menampilkan tema lama, unregister service worker dari DevTools Application dan reload.

Tidak ada migration baru. Pastikan migration versi ZINE sebelumnya sudah dijalankan dengan `php artisan migrate`. Jangan memakai migrate:fresh pada database yang berisi data. Full source tidak menyertakan vendor, node_modules, .env atau hasil build; ikuti setup Laravel bila memasang project baru.

## Perubahan
- Shortcut enam fitur penghuni, hero desktop retro, ilustrasi SVG orisinal, panel titlebar Aero, tombol dan ikon enamel, tampilan responsif. Jendela adalah section biasa; tidak ada tombol close/minimize palsu.
- Landing page dengan frame demo 3D yang terhubung ke route asli dan form cari kos yang dipertahankan.
- Tema bersama untuk layout pengguna, autentikasi, dan explorer publik; tidak mengubah panel Filament secara individual.
- Service worker menggunakan versi cache baru. Logika backend, database, model 3D, pembayaran manual, dan Livewire tidak diubah.

## Pengujian
- Laravel route:list --json: 98 route (termasuk vendor) dengan vendor dari ZIP awal, hanya untuk pengujian lokal.
- 5 template Blade diubah berhasil dikompilasi; render dashboard berisi data, dashboard kosong, dan landing tanpa listing berhasil.
- Preview statis Chromium menggunakan markup Blade yang dirender, CSS build lama, data contoh, topbar disederhanakan, dan sidebar mobile ditutup; lebar 320,390,768,1024,1280,1440 tanpa overflow horizontal. Hover ikon dan reduced motion diuji.
- SVG dapat diparse; CSS dan service worker diperiksa.
- `view:cache` penuh terhambat DOMDocument yang tidak tersedia; pengujian database, Livewire runtime, build Vite baru, autentikasi, pembayaran dan WebGL belum dijalankan. Preview bukan bukti fungsi end-to-end. Jalankan `php artisan test` di lingkungan testing terpisah dan uji alur akun/pembayaran sendiri sebelum deployment.
