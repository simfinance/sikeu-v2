<?php

/*
|--------------------------------------------------------------------------
| Tema Sakti
|--------------------------------------------------------------------------
| Warna merek aplikasi. Isi dengan kode hex di .env (tanda kutip wajib):
|   THEME_PRIMARY="#4f46e5"   tombol, fokus input, judul, panel utama
|   THEME_ACCENT="#0284c7"    ujung gradasi
|   THEME_SIDEBAR="dark"      "dark" (gradasi pekat) atau "light" (putih)
|
| Perubahan berlaku setelah halaman dimuat ulang, tanpa npm run build.
| Jika config pernah di-cache: php artisan config:clear
*/

return [
    'primary' => env('THEME_PRIMARY', '#4f46e5'),
    'accent'  => env('THEME_ACCENT', '#0284c7'),
    'sidebar' => env('THEME_SIDEBAR', 'dark'),
];