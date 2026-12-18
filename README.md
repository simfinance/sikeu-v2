# Sakti

Master project Laravel untuk starter pengembangan aplikasi internal. Berisi fondasi yang hampir selalu dibutuhkan:
login, hak akses berbasis role, menu dan halaman dinamis dari database, serta tiga jenis log
(login, error, dan aktivitas data). Aplikasi baru cukup menambah modul di atas fondasi ini.

## Daftar isi

1. [Stack](#stack)
2. [Fitur](#fitur)
3. [Instalasi](#instalasi)
4. [Konfigurasi `.env`](#konfigurasi-env)
5. [Akun awal](#akun-awal)
6. [Struktur folder](#struktur-folder)
7. [Cara kerja akses dan menu](#cara-kerja-akses-dan-menu)
8. [Aturan wajib](#aturan-wajib)
9. [Menambah modul baru](#menambah-modul-baru)
10. [Logging](#logging)
11. [Frontend](#frontend)
12. [Deploy ke produksi](#deploy-ke-produksi)
13. [Pemecahan masalah](#pemecahan-masalah)
14. [Batasan dan backlog](#batasan-dan-backlog)

## Stack

| Bagian | Pilihan |
|---|---|
| Framework | Laravel 13, PHP 8.3 atau lebih baru |
| Database | MySQL atau MariaDB (yang diuji). Query ditulis agar kompatibel dengan PostgreSQL dan SQLite, tetapi belum diuji |
| Tampilan | Blade, Tailwind CSS v4, Vite 8 |
| JavaScript | jQuery 4 (dipasang lewat npm, tanpa CDN). Tanpa framework JS |
| Ikon | blade-ui-kit/blade-heroicons (Heroicons outline) |
| Autentikasi | Buatan sendiri, login memakai **username** |
| Server yang dipakai pengembangan | Nginx dan PHP-FPM, di belakang firewall atau reverse proxy |

## Fitur

- **Login** dengan username, pembatas 5 percobaan per menit (per username dan IP), user nonaktif tidak bisa masuk dan otomatis dikeluarkan.
- **Role dan akses menu.** Satu role per user. Role Super Admin selalu lolos. Role lain hanya membuka halaman yang dicentang.
- **Menu dan route dinamis.** Halaman didaftarkan lewat tabel `menus`. Sidebar dibuat dari tabel yang sama dan difilter sesuai akses.
- **Halaman admin:** Menu, Role, User, Token Access (modul terpisah), Log Auth, Log Error, Log Aktivitas, dan Profil.
- **Log Auth:** login, login gagal, terkunci, logout. Dilengkapi deteksi pola login gagal berulang.
- **Log Error:** hanya exception tak terduga, digabung per jenis error, lengkap dengan saran perbaikan. Error database dicatat ke file log.
- **Log Aktivitas:** setiap tambah, ubah, dan hapus data lewat model, dengan nilai sebelum dan sesudah.
- **Halaman error** yang jelas (401, 403, 404 dengan saran, 419, 429, 5xx) dan respons JSON seragam untuk AJAX.
- **Pruning log** otomatis harian.
- **Tema** warna dan logo dapat diganti tanpa mengubah kode.

## Instalasi

Prasyarat: PHP 8.3+ dengan ekstensi umum Laravel, Composer, Node.js (versi yang diminta Vite 8, lihat pesan `npm install`), dan MySQL atau MariaDB.

```bash
git clone <url-repo> sakti
cd sakti

composer install
cp .env.example .env
php artisan key:generate

# Sesuaikan .env (database, tema, masa simpan log). Buat databasenya lebih dulu.

php artisan migrate --seed

npm install
npm run build
```

Untuk pengembangan lokal:

```bash
php artisan serve
```

Setelah mengubah file di `resources/css` atau `resources/js`, jalankan `npm run build` lagi. Untuk membangun otomatis saat file berubah, gunakan `npx vite build --watch`.

> Di server pengembangan bersama, **jangan** memakai `npm run dev`. Perintah itu membuat file `public/hot` yang membuat browser mencari aset ke `localhost:5173` milik komputer pengguna, sehingga halaman tampil tanpa gaya. Jika file itu sempat terbuat, hapus.

## Konfigurasi `.env`

Variabel khusus Sakti (di luar bawaan Laravel):

| Variabel | Bawaan | Fungsi |
|---|---|---|
| `APP_NAME` | `Sakti` | Nama aplikasi di judul halaman, sidebar, dan halaman error |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu. Jam di topbar mengikuti nilai ini |
| `APP_LOCALE` | `id` | Bahasa. Pesan validasi ada di `lang/id/validation.php` |
| `SESSION_DRIVER` | `database` | Dibutuhkan untuk daftar sesi di Profil dan pengakhiran sesi saat password diganti |
| `CACHE_STORE` | `database` | Cache menu dan route dinamis |
| `THEME_PRIMARY` | `#4f46e5` | Warna utama (hex, tanda kutip wajib) |
| `THEME_ACCENT` | `#0284c7` | Warna pendamping gradasi |
| `THEME_SIDEBAR` | `dark` | `dark` (gradasi pekat) atau `light` (putih) |
| `LOG_RETENTION_AUTH_DAYS` | `90` | Masa simpan `log_auth`. `0` berarti tidak pernah dihapus |
| `LOG_RETENTION_ACTIVITY_DAYS` | `90` | Masa simpan `log_activity` (jejak audit, sesuaikan kebijakan organisasi) |
| `LOG_RETENTION_ERROR_DAYS` | `180` | Masa simpan `log_error`, dihitung dari terakhir kali error muncul |

Perubahan tema berlaku setelah halaman dimuat ulang, tanpa `npm run build`. Jika config pernah di-cache, jalankan `php artisan config:clear`.

**Logo:** timpa file `public/logo.png` (disarankan persegi, latar transparan). Logo di login, sidebar, halaman error, dan favicon ikut berganti. Alamatnya diberi versi dari waktu ubah file, jadi cache browser tidak menghalangi.

**Proxy atau firewall:** IP-nya ditulis di `bootstrap/app.php` pada `trustProxies(at: [...])`. Tanpa ini, alamat IP di log dan sesi adalah IP firewall, bukan IP pengguna. Pastikan firewall meneruskan header `X-Forwarded-For`.

## Akun awal

`php artisan migrate --seed` membuat:

| Username | Password | Role |
|---|---|---|
| `admin` | `ganti-password-ini` | Super Admin |

**Ganti password ini segera** lewat menu profil di pojok kanan atas.

`php artisan db:seed --class=DemoAccessSeeder` membuat role `Staff` dan user `staff` (`staff-demo-123`) untuk menguji pembatasan akses. **Hanya untuk pengembangan, jangan dijalankan di produksi.**

`RegroupMenuSeeder` hanya untuk memindahkan menu pada database lama ke struktur Pengaturan dan Log. Instalasi baru tidak membutuhkannya.

Struktur menu bawaan:

| Group | Menu |
|---|---|
| Pengaturan | Menu, Role, User, Token Access |
| Log | Log Auth, Log Error, Log Aktivitas |

Dashboard, Profil, dan Logout adalah route sistem: terbuka untuk semua user yang login dan tidak ada di tabel menu.

## Struktur folder

```
app/
  Console/Commands/PruneLogs.php        logs:prune
  Http/
    Controllers/
      Auth/LoginController.php
      Pengaturan/                       Menu, Role, User, LogAuth, LogError, LogActivity
      ProfileController.php
      PlaceholderController.php         halaman sementara untuk menu yang belum dibuat
    Middleware/
      EnsureMenuAccess.php              pembatasan akses per route
      EnsureUserIsActive.php            mengeluarkan user yang dinonaktifkan
    Requests/                           validasi (Auth, Pengaturan, Profile)
  Listeners/                            catat login, login gagal, lockout, logout ke log_auth
  Models/                               User, Role, Menu, LogAuth, LogError, LogActivity
    Concerns/Auditable.php              catat tambah/ubah/hapus ke log_activity
    Concerns/HasUserStamps.php          isi created_by dan updated_by
  Services/
    MenuService.php                     akses, sidebar, dan cache menu
    ErrorLogger.php                     pencatat error ke log_error
    ActivityLogger.php                  pencatat aktivitas
    NotFoundSuggester.php               saran halaman untuk 404
    LoginThreatDetector.php, LogFileSearch.php, SessionService.php
  Support/
    DynamicRoutes.php                   mendaftarkan route halaman dari tabel menus
    ControllerCatalog.php, MenuIcons.php, Theme.php
    ErrorPage.php (teks halaman error), ErrorAdvisor.php (saran perbaikan), TraceParser.php
    ActivityCatalog.php, ActivityDiff.php, AuthLogCatalog.php
  View/Components/Sidebar.php
config/theme.php, retention.php
database/migrations, seeders
lang/id/validation.php
resources/
  css/        app.css (entri), layout.css, components.css, lists.css
    pages/    CSS khusus satu halaman
  js/         app.js (entri)
    core/     ui.js, ajax.js, layout.js, list.js, clipboard.js
    pages/    JS khusus satu halaman
  views/      auth, components (layout dan sidebar), errors, pengaturan, profile, pagination
routes/web.php, console.php
```

## Cara kerja akses dan menu

**Tabel inti**

| Tabel | Isi |
|---|---|
| `users` | Akun. Satu role per user (`role_id`). Kolom `is_active`, `last_login_at` |
| `roles` | Role. `is_super_admin` menandai role yang selalu lolos |
| `menus` | Group (tanpa route) dan halaman (punya `route_name`, `uri`, `controller`). Maksimal dua tingkat |
| `role_menu` | Halaman yang boleh dibuka tiap role. Group tidak disimpan di sini |
| `log_auth`, `log_error`, `log_activity` | Tiga jenis log |

**Alur satu request ke halaman:**

1. Aplikasi memulai dan `DynamicRoutes::register()` membaca tabel `menus` (di-cache), lalu mendaftarkan route halaman.
2. `EnsureUserIsActive` mengeluarkan user nonaktif.
3. `EnsureMenuAccess` mencari menu pemilik route. Menu `users.index` memiliki semua route berawalan `users.`. Super Admin lolos. Route yang tidak dimiliki menu mana pun lolos untuk semua user login. Route tanpa nama ditolak (403) untuk non-super-admin. Selain itu, menu harus aktif **dan** ada di `role_menu` milik role user.
4. Sidebar dibuat dari tabel yang sama dan hanya menampilkan halaman yang boleh dibuka. Group tampil jika punya minimal satu anak yang tampil.

Menonaktifkan atau menghapus menu menutup aksesnya. Menonaktifkan group menutup seluruh submenunya.

**Menu sistem** (Pengaturan, Menu, Role) ditandai `is_system`: tidak bisa dihapus atau dinonaktifkan agar admin tidak mengunci dirinya.

## Aturan wajib

Aturan ini menjaga fondasi tetap benar. Melanggarnya biasanya tidak menghasilkan error, tetapi akses atau log menjadi bolong.

**Route**

1. **Route halaman dari tabel menu hanya GET** (`index`, `create`, `show`, `edit`). `route_name` menu halaman wajib berakhiran `.index`.
2. **Route backend** (POST, PUT, PATCH, DELETE, AJAX, export, upload) ditulis manual di `routes/web.php`, di dalam group `auth`, dan **di atas** `DynamicRoutes::register()`.
3. **Nama route manual wajib berawalan prefix menu pemiliknya** (`users.store`, `users.data`). Route tanpa nama ditolak untuk non-super-admin. Route dengan awalan yang tidak dimiliki menu mana pun terbuka untuk semua user yang login.
4. Daftar yang dicari, difilter, atau dipaginasi tanpa mengubah URL memakai route GET `{modul}.data` yang membalas JSON (lihat `users.data`).
5. **Jangan jalankan `php artisan route:cache` atau `php artisan optimize`.** Keduanya membekukan route dari kondisi database saat itu, sehingga menu baru tidak muncul. Closure di `routes/web.php` juga membuat `route:cache` gagal.
6. Nama route menu yang sudah dihapus **tetap terkunci** dan tidak bisa dipakai menu lain. Tujuannya agar route backend manual miliknya tidak tiba-tiba terbuka untuk semua user.

**Data**

7. **Ubah data lewat model**, bukan `Model::where()->update()` atau `delete()` massal. Update massal tidak memicu event: perubahannya tidak tercatat di Log Aktivitas dan cache menu tidak dibersihkan.
8. Akses menu sebuah role diubah lewat `MenuService::syncRoleMenus()`, bukan `$role->menus()->sync()`. Method itu mencatat log dan membersihkan cache.
9. Password disimpan lewat model (cast `hashed`). Jangan menyimpan password lewat `DB::table()`.
10. Username, email, dan nama role bersifat unik **termasuk yang sudah dihapus** (soft delete). Validasi sudah menyertakannya.
11. `is_super_admin` dan `is_system` sengaja tidak mass-assignable.
12. Hanya Super Admin yang boleh membuat, mengubah, menonaktifkan, atau menghapus akun Super Admin. Super Admin aktif terakhir tidak bisa dinonaktifkan atau dihapus.

**Frontend**

13. Satu halaman satu file Blade. Layout memakai `<x-layouts.app>`. Setiap halaman dan layout baru wajib memuat `@brandHead` di `<head>`, tepat setelah `@vite`.
14. Tidak ada `<style>`, `style=""`, atau `<script>` di Blade. Gaya dan skrip yang dipakai banyak halaman ada di CSS dan JS master, yang khusus satu halaman ada di folder `pages/`.
15. jQuery 4 sudah menghapus beberapa fungsi lama, antara lain `$.trim`, `$.isArray`, `$.isFunction`, `$.type`, dan `$.parseJSON`. Pakai padanan bawaan JavaScript. Baca atribut `data-*` yang berisi teks dengan `.attr()`, bukan `.data()`, karena `.data()` mengubah nilai yang tampak seperti angka atau JSON.

**Server**

16. Perintah artisan yang menulis ke `storage` dijalankan sebagai user web server: `sudo -u www-data env HOME=/tmp php artisan ...`. Menjalankannya sebagai user lain membuat file milik user itu, dan PHP-FPM gagal menulisnya kemudian.

## Menambah modul baru

Contoh: modul Pegawai di group Master.

1. **Model dan migration.** Tambahkan `softDeletes()`, `created_by`, dan `updated_by` pada tabel. Pada model: `use Auditable, HasUserStamps, SoftDeletes;`.
2. **Controller** di `app/Http/Controllers/Master/PegawaiController.php`. Method GET (`index`, `create`, `edit`, `show`) akan terdaftar otomatis dari tabel menu. Method lain (`data`, `store`, `update`, `destroy`) perlu route manual.
3. **Route backend** di `routes/web.php`, di atas `DynamicRoutes::register()`:
```php
   Route::get('master/pegawai/data', [PegawaiController::class, 'data'])->name('pegawai.data');
   Route::resource('master/pegawai', PegawaiController::class)
       ->only(['store', 'update', 'destroy'])
       ->names('pegawai');
```
   Route `data` wajib ditulis sebelum resource, agar `.../data` tidak tertelan route `.../{pegawai}`.
4. **Daftarkan menu** di **Pengaturan > Menu**: jenis Halaman, nama route `pegawai` (akhiran `.index` ditambahkan otomatis), URI `master/pegawai`, controller dipilih dari daftar, induk grup Master. Untuk instalasi baru, tambahkan juga ke `DatabaseSeeder`.
5. **Beri akses** di **Pengaturan > Role**.
6. **Log Aktivitas.** Model yang memakai `Auditable` otomatis tercatat. Untuk nama modul yang rapi dan pencarian nama data, tambahkan satu entri di `ActivityCatalog::registry()`.
7. **Tampilan.** Contoh paling lengkap ada di `resources/views/pengaturan/users` dan `resources/js/pages/users-*.js`. Untuk daftar dengan pencarian dan paginasi tanpa mengubah URL, pakai `createList()` dari `resources/js/core/list.js` dan partial `_list.blade.php` yang dipakai bersama halaman dan endpoint `data`.
8. Jalankan `npm run build`. File baru di `resources/css/pages` dan `resources/js/pages` otomatis menjadi input build tanpa mengubah `vite.config.js`.

Jika halaman belum siap, pilih `PlaceholderController` di form menu sebagai pengganti sementara.

## Logging

| Log | Isi | Dicatat oleh |
|---|---|---|
| `log_auth` | login, login gagal, terkunci (sekali per menit per username dan IP), logout | Listener di `app/Listeners` |
| `log_error` | Exception tak terduga, satu baris per jenis error (fingerprint) dengan hitungan kemunculan | `ErrorLogger`, dipanggil dari `bootstrap/app.php` |
| `log_activity` | Tambah, ubah, hapus, pulihkan data. Hanya field yang berubah. Password dicatat tanpa nilai | Trait `Auditable` |

Yang **tidak** masuk `log_error`: 404, 403, 401, 419, 422, 429, dan semua `abort()`. Itu bukan kesalahan program dan cukup mendapat halaman yang jelas bagi user. Error database (`QueryException` dan sejenisnya) hanya ditulis ke `storage/logs/laravel.log` karena database mungkin sedang bermasalah. Jika penulisan ke tabel gagal, pencatat otomatis jatuh ke file log.

Halaman 500 menampilkan **kode error** (8 karakter pertama fingerprint). Kode yang sama dipakai di tabel, di Log Error, dan di `laravel.log` sebagai `[KODE]`. Pencarian kode di Log Error otomatis memeriksa file log jika kode tidak ada di tabel.

Input request pada `log_error` disamarkan untuk kunci yang mengandung `password`, `token`, `secret`, `authorization`, `api_key`, `credential`, dan `cookie`.

**Pruning:** `php artisan logs:prune` dijadwalkan harian pukul 02:00. Coba dulu dengan `php artisan logs:prune --dry-run`. Scheduler membutuhkan satu entri cron sebagai user web server:

```cron
* * * * * cd /var/www/sakti && php artisan schedule:run >> /dev/null 2>&1
```

## Frontend

**CSS**

| Berkas | Peran |
|---|---|
| `app.css` | Entri Tailwind, token warna (`brand-*`, `accent-*`), dan impor berkas lain |
| `layout.css` | Latar, sidebar, topbar, area konten |
| `components.css` | Kelas komponen: `.btn`, `.input`, `.card`, `.data-table`, `.badge`, `.alert`, `.toast`, `.modal` |
| `lists.css` | Bilah filter, kartu ringkasan, tata letak halaman detail |
| `pages/*.css` | Khusus satu halaman. Awali dengan `@reference '../app.css';` agar `@apply` bekerja |

Aturan praktis: pola yang muncul tiga kali atau lebih dijadikan kelas komponen.

Warna merek dibaca dari variabel CSS saat halaman dibuka, jadi mengubah `THEME_PRIMARY` tidak perlu build ulang. Tailwind hanya membaca nama class yang tertulis utuh. Jangan menyusun nama class dari variabel (`bg-{{ $warna }}-500`).

**JavaScript**

| Berkas | Peran |
|---|---|
| `core/ui.js` | `toast()` dan `confirmDialog()` (elemen `<dialog>`) |
| `core/ajax.js` | Header CSRF dan penanganan error AJAX seragam. 401 mengarahkan ke login, 422 dan 4xx tampil sebagai toast |
| `core/list.js` | `createList()`: pencarian, filter, dan paginasi lewat AJAX tanpa mengubah URL |
| `core/clipboard.js` | `copyText()` dengan cadangan untuk server HTTP |
| `core/layout.js` | Sidebar mobile, menu pengguna, dan jam topbar |

Untuk menangani error AJAX sendiri pada satu request, gunakan `$.ajax({ ..., skipGlobalError: true })`.

**Ikon:** nama ikon menu disimpan di kolom `menus.icon` dan dipilih dari daftar `MenuIcons::NAMES`. Untuk menambah pilihan, tambahkan nama Heroicons (outline) ke daftar itu.

## Deploy ke produksi

Backup database dikelola tim infrastruktur.

**Sebelum go-live**

- [ ] `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] Ganti password `admin`. **Jangan** jalankan `DemoAccessSeeder`
- [ ] Sesuaikan masa simpan `LOG_RETENTION_*` dengan kebijakan organisasi (terutama `log_activity`)
- [ ] Isi `trustProxies` dengan IP proxy atau firewall yang benar, dan pastikan header `X-Forwarded-For` diteruskan
- [ ] Jika memakai HTTPS: `SESSION_SECURE_COOKIE=true`
- [ ] Pasang cron scheduler sebagai user web server
- [ ] Pastikan `storage` dan `bootstrap/cache` dapat ditulis user PHP-FPM, tanpa `chmod 777`

**Perintah deploy**

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan event:cache
php artisan view:cache
```

Jangan menambahkan `route:cache` dan `optimize` (lihat [Aturan wajib](#aturan-wajib) nomor 5). Setelah menambah listener baru, jalankan `php artisan event:clear` lalu `event:cache` lagi.

**Izin file.** Folder `storage` dan `bootstrap/cache` dimiliki user PHP-FPM (misalnya `www-data`) dan diberi setgid agar file baru mewarisi grup. Jika orang yang menjalankan artisan perlu ikut menulis, masukkan akunnya ke grup tersebut. Channel log `single` di `config/logging.php` memakai `'permission' => 0664` agar file log baru dapat ditulis grup.

**Mode pemeliharaan.** `php artisan down` memakai halaman bawaan Laravel. Untuk memakai halaman 503 Sakti: `php artisan down --render="errors::503"`. Periksa tampilannya setelah dicoba.

## Pemecahan masalah

| Gejala | Penyebab dan perbaikan |
|---|---|
| Halaman menu masih berisi "akan dibuat pada tahap berikutnya" | Kolom `controller` menu masih `PlaceholderController`. Ubah di Pengaturan > Menu, lalu pastikan cache dibersihkan |
| Menu baru tidak muncul di sidebar, atau halamannya 404 | Menu mungkin dilewati karena controller tidak valid atau route bentrok. Lihat `grep "Route dinamis dilewati" storage/logs/laravel.log`. Lalu `php artisan cache:forget menus.routes`. Pastikan tidak ada `route:cache` |
| `tempnam(): file created in the system's temporary directory` | `storage/framework/views` tidak dapat ditulis user PHP-FPM. Perbaiki pemilik dan izin folder |
| `Permission denied` saat menulis `laravel.log` dari artisan | File dibuat user lain. Jalankan artisan sebagai user web server, dan pasang `'permission' => 0664` pada channel log |
| IP di log dan sesi adalah IP firewall | `trustProxies` belum berisi IP proxy, atau firewall tidak meneruskan `X-Forwarded-For` |
| `Unable to locate file in Vite manifest` atau halaman tanpa gaya | Jalankan `npm run build`. Hapus `public/hot` jika ada |
| Class Tailwind baru tidak berlaku | Jalankan `npm run build` ulang |
| `... is not a function` pada skrip jQuery | Kemungkinan memakai fungsi yang sudah dihapus di jQuery 4 (aturan nomor 15) |
| Tidak bisa login setelah 5 kali salah | Tunggu satu menit. Kejadian ini tercatat sebagai Terkunci di Log Auth |
| Tidak bisa membuat role, user, atau menu dengan nama yang sama dengan yang sudah dihapus | Disengaja: nama itu tetap terkunci (aturan nomor 6 dan 10). Pakai nama lain |
| Cron berjalan tetapi pruning tidak | Pastikan cron dipasang sebagai user web server dan `php artisan schedule:list` menampilkan `logs:prune` |

## Batasan dan backlog

Hal berikut **belum ada**. Sebagian sengaja ditunda, jadi pertimbangkan sebelum project dipakai untuk aplikasi yang menuntutnya.

- **Test otomatis (Pest).** Belum ada sama sekali. Prioritas pertama untuk master project: akses middleware, route tanpa nama, pencatatan login, fallback `ErrorLogger`, dan penyamaran password di log. Pastikan `phpunit.xml` memakai database terpisah sebelum memakai `RefreshDatabase`.
- **Paksa ganti password saat login pertama.** Admin yang membuat akun mengetahui password sementaranya. Butuh kolom `must_change_password`, middleware, dan opsi di form User.
- **Lupa dan reset password lewat email.** Butuh SMTP. Kejadian `password_reset` sudah disiapkan filternya di Log Auth.
- **Dashboard** masih sapaan sederhana. Perhitungan login hari ini dan error terbuka dapat memakai ulang kode dari modul log.
- Pemulihan menu, role, dan user yang sudah dihapus dari UI. Sementara bisa lewat tinker, misalnya `App\Models\User::onlyTrashed()->where('username', 'budi')->first()->restore();`.
- Autentikasi dua langkah, ekspor log ke CSV, notifikasi ke programmer saat ada error baru.
- Perapian: halaman User belum memakai `core/list.js`, dan `pages/log-error.css` memuat gaya yang kini juga ada di `lists.css`.
- Hanya satu role per user.