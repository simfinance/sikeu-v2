# Sakti: Checkpoint (9 Okt 2026)

Status: halaman login SELESAI dan lolos uji.

## Stack terkunci
- Laravel 13 (PHP 8.3+), MySQL, Blade + Tailwind v4 + Vite
- Auth buatan sendiri (tanpa Breeze), login pakai username
- Server: Nginx + PHP-FPM (user www-data), di belakang firewall
- Cache dan session: driver database
- Timezone Asia/Jakarta, locale id, nama aplikasi Sakti

## Sudah selesai
1. Migration: roles, users, menus, role_menu, log_auth, log_error, log_activity
2. Model: Role, Menu, User, LogAuth, LogError, LogActivity
3. Auth: LoginRequest, LoginController, 3 listener (login, gagal, logout) ke log_auth, last_login_at, rate limit 5x
4. Akses: MenuService (cache per role), middleware EnsureMenuAccess, sidebar dinamis
5. Route halaman dinamis dari tabel menus (App\Support\DynamicRoutes)
6. Halaman error: 401, 403, 404 (dengan saran menu), 419, 429, 500, 503, 4xx, 5xx
7. ErrorLogger ke log_error (fingerprint, occurrences, payload di-mask, fallback ke laravel.log)
8. Auditable dan HasUserStamps ke log_activity (created, updated, deleted, restored)
9. Login Tailwind (satu file), favicon public/logo.png, warna lewat .env (THEME_PRIMARY, THEME_ACCENT) via @brandHead

## Aturan project
- Satu blok kode utuh per file; semua file yang disebut harus dibuat.
- Satu halaman = satu file Blade. Pisahkan komponen hanya jika benar-benar dipakai bersama (dan tanya dulu).
- Route dari database HANYA GET (index, create, show, edit). Route backend (POST/PUT/DELETE, AJAX, export) manual di routes/web.php, di atas DynamicRoutes::register(), dengan nama berawalan prefix menu.
- Route di group akses WAJIB bernama; tanpa nama = 403 untuk non-super-admin.
- Menu halaman: route_name wajib berakhiran .index, controller di App\Http\Controllers\.
- Jangan pakai php artisan route:cache.
- Data diubah lewat model (update/delete massal tidak tercatat dan tidak membersihkan cache).
- Akses role diubah lewat MenuService::syncRoleMenus().
- Setiap halaman/layout baru wajib memuat @brandHead di <head> setelah @vite.
- Jangan npm run dev di server (buat public/hot); pakai npm run build.
- Tailwind v4: gradasi bg-linear-to-*, warna merek brand-* dan accent-*.
- Perintah artisan/tinker yang menulis storage: sudo -u www-data env HOME=/tmp php artisan ...

## Cek sebelum lanjut
- IP firewall sudah terisi di trustProxies (bootstrap/app.php).
- Route uji (uji/*) sudah dihapus dari routes/web.php.
- APP_DEBUG sesuai kebutuhan.
- User demo staff / staff-demo-123 hanya untuk dev, jangan ke produksi.

## Berikutnya
1. Layout aplikasi: satu file layouts/app.blade.php (header, sidebar dinamis, menu mobile, Alpine.js) - SUDAH DISETUJUI.
2. Halaman error bergaya sama dengan login.
3. Halaman admin: Role (centang akses), Menu (dropdown controller), User (+ keluarkan otomatis user nonaktif), viewer 3 log.
4. Lupa/reset/ganti password.
5. Pruning log terjadwal (90 hari auth/activity, 180 hari error), test Pest (database terpisah).

## Integrasi LPJ SAKTI — aturan penggantian KBS menjadi BKK

- KBS merupakan hutang pegawai kepada kasir dan harus diselesaikan penuh berdasarkan nominal KBS awal.
- Ketika LPJ diproses, status KBS asal wajib ditutup/selesai tanpa bergantung pada nominal LPJ, sisa KBS, atau akumulasi nominal laporan sebelumnya.
- LPJ menghasilkan transaksi BKK baru. Nominal BKK selalu mengikuti nominal LPJ yang disetujui, baik lebih kecil, sama, maupun lebih besar dari nominal KBS.
- Penyelesaian KBS dan pengeluaran BKK adalah dua pergerakan kas yang berbeda: saat LPJ diproses, SIKEU membuat BKM penerimaan pengembalian sebesar nominal KBS awal terlebih dahulu, kemudian membuat BKK pengeluaran sebesar nominal LPJ.
- Selisih nominal KBS dan LPJ tidak boleh menolak proses LPJ:
  - LPJ lebih kecil: selisih tetap menjadi dana kasir setelah BKK.
  - LPJ sama: tidak ada selisih.
  - LPJ lebih besar: selisih menjadi tambahan pengeluaran kasir melalui BKK.
- Kasir harus melihat nominal KBS, nominal BKK/LPJ, dan informasi selisih sebelum memproses.
- **Saldo kasir belum diubah pada tahap ini.** BKM pengembalian KBS dan BKK LPJ sudah dicatat sebagai dua transaksi terpisah; perhitungan dan pencatatan dampaknya ke saldo kasir dikerjakan terpisah pada tahap terakhir.
- Alur CASHOUT/BKK biasa dan KBS biasa tetap tidak berubah.
