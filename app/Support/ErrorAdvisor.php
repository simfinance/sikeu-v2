<?php

namespace App\Support;

use App\Models\LogError;
use Illuminate\Support\Str;

/**
 * Saran perbaikan untuk sebuah error, dibuat dari pola pesan dan jenis exception.
 * Sifatnya petunjuk awal berbasis aturan, bukan diagnosis. Menambah saran baru cukup dengan
 * menambah satu closure di rules(): kembalikan self::advice(...) jika pola cocok, atau null.
 */
class ErrorAdvisor
{
    private const MAX_ITEMS = 3;

    /**
     * @param  array{file: string, line: int, from: string}|null  $origin
     * @return array{items: array<int, array<string, mixed>>, general: array<int, string>}
     */
    public static function for(LogError $log, ?array $origin): array
    {
        $context = [
            'class'   => (string) $log->exception_class,
            'message' => (string) $log->message,
            'file'    => (string) $log->file,
        ];

        $items = [];

        foreach (self::rules() as $rule) {
            $item = $rule($context);

            if ($item !== null) {
                $items[] = $item;
            }

            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
        }

        return ['items' => $items, 'general' => self::general($log, $origin)];
    }

    /**
     * @param  array<int, string>  $steps
     * @param  array<int, string>  $commands
     * @return array{title: string, cause: string, steps: array<int, string>, commands: array<int, string>}
     */
    private static function advice(string $title, string $cause, array $steps, array $commands = []): array
    {
        return compact('title', 'cause', 'steps', 'commands');
    }

    /** Langkah umum yang berlaku untuk hampir semua error. */
    private static function general(LogError $log, ?array $origin): array
    {
        $steps = [];

        if ($origin !== null) {
            $steps[] = $origin['from'] === 'exception'
                ? "Mulai dari {$origin['file']}:{$origin['line']}, tempat error terjadi."
                : "Error terjadi di dalam framework atau paket. Mulai dari {$origin['file']}:{$origin['line']}, yaitu kode aplikasi pertama yang memanggilnya.";
        } else {
            $steps[] = 'Tidak ada frame kode aplikasi pada trace (trace mungkin terpotong). Cari dari URL dan jenis error di atas.';
        }

        if (self::isVendorFile((string) $log->file)) {
            $steps[] = 'Jangan mengubah file di folder vendor. Perubahan akan hilang saat composer install. Perbaiki cara kode aplikasi memanggil paket tersebut.';
        }

        $steps[] = $log->method === 'CLI'
            ? 'Jalankan ulang perintah artisan yang sama untuk mereproduksi error.'
            : "Reproduksi: buka {$log->method} {$log->url} dengan data yang sama (lihat Konteks kemunculan terakhir).";

        $steps[] = 'Untuk melihat nilai variabel, tambahkan dd($variabel) atau Log::debug() sementara di sekitar titik awal. Di komputer lokal, APP_DEBUG=true menampilkan halaman error lengkap (jangan aktifkan di produksi).';
        $steps[] = 'Setelah diperbaiki, tandai selesai di panel Penanganan. Jika error muncul lagi, statusnya otomatis kembali terbuka dengan tanda Kambuh.';

        return $steps;
    }

    private static function isVendorFile(string $file): bool
    {
        return str_starts_with($file, 'vendor/') || str_contains($file, '/vendor/');
    }

    private static function relative(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $base = str_replace('\\', '/', base_path()).'/';

        return Str::startsWith($path, $base) ? Str::after($path, $base) : $path;
    }

    /**
     * Aturan saran, dari yang paling spesifik. Maksimal MAX_ITEMS yang cocok ditampilkan.
     *
     * @return array<int, \Closure(array{class: string, message: string, file: string}): (array<string, mixed>|null)>
     */
    private static function rules(): array
    {
        return [
            // Error di dalam file Blade
            static function (array $c): ?array {
                $hasView = preg_match('/\(View: ([^)]+)\)/', $c['message'], $m) === 1;

                if (! $hasView && ! str_contains($c['file'], 'storage/framework/views/')) {
                    return null;
                }

                $steps = [];

                if ($hasView) {
                    $steps[] = 'Buka file Blade yang disebut di akhir pesan: '.self::relative($m[1]).'.';
                }

                $steps[] = 'Penyebab sebenarnya ada di bagian depan pesan (sebelum "(View: ...)"). Cari baris Blade yang memakai variabel, method, atau key yang disebut di sana.';
                $steps[] = 'Nomor baris di kolom lokasi dan trace merujuk ke file hasil kompilasi di storage/framework/views, jadi tidak sama dengan nomor baris di file Blade.';
                $steps[] = "Pastikan semua variabel yang dipakai Blade sudah dikirim dari controller, misalnya view('halaman', compact('data')), dan tidak bernilai null.";

                return self::advice(
                    'Error terjadi saat merender file Blade',
                    'Pesan berasal dari kode di dalam file Blade (atau komponen yang dipanggilnya), bukan dari controller.',
                    $steps,
                    ['php artisan view:clear'],
                );
            },

            // Vite
            static function (array $c): ?array {
                $notFound = preg_match('/Unable to locate file in Vite manifest: ([^\s]+?)\.?(?:\s|$)/', $c['message'], $m) === 1;
                $noManifest = str_contains($c['message'], 'Vite manifest not found');

                if (! $notFound && ! $noManifest) {
                    return null;
                }

                $steps = $notFound
                    ? [
                        'File '.$m[1].' belum ada di hasil build. Pastikan file tersebut benar-benar ada di folder resources.',
                        'File CSS dan JS halaman otomatis menjadi input build jika diletakkan di resources/css/pages atau resources/js/pages. Nama di @vite(...) harus sama persis dengan path file.',
                        'Jalankan build ulang setiap menambah atau mengubah file di folder tersebut.',
                    ]
                    : [
                        'Aset belum pernah dibuild di server ini (public/build/manifest.json tidak ada).',
                        'Jalankan build, lalu pastikan folder public/build ikut ter-deploy dan dapat dibaca web server.',
                        'Jangan memakai npm run dev di server: perintah itu membuat public/hot yang membuat browser mencari aset ke localhost.',
                    ];

                return self::advice(
                    'Aset Vite tidak ditemukan',
                    'Halaman memanggil file lewat @vite, tetapi file tersebut tidak ada di manifest hasil build.',
                    $steps,
                    ['npm run build', 'ls public/build/assets'],
                );
            },

            // Ikon tidak ada
            static function (array $c): ?array {
                if (preg_match('/Svg by name "([^"]+)" from set "([^"]+)" not found/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Ikon \"{$m[1]}\" tidak ditemukan",
                    'Nama ikon tidak ada di set Heroicons yang terpasang, atau paket ikon belum terpasang.',
                    [
                        'Cek nama ikon di heroicons.com (varian outline). Nama ditulis huruf kecil dengan tanda hubung, misalnya cog-6-tooth.',
                        'Jika berasal dari menu, perbaiki di Pengaturan > Menu: pilih ikon dari daftar yang tersedia.',
                        'Jika paket belum terpasang, pasang dan bersihkan cache ikon.',
                    ],
                    ['composer require blade-ui-kit/blade-heroicons', 'php artisan icons:clear'],
                );
            },

            // Route tidak ada
            static function (array $c): ?array {
                if (preg_match('/Route \[([^\]]+)\] not defined/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Route \"{$m[1]}\" tidak terdaftar",
                    'Kode memanggil route(...) dengan nama yang tidak ada. Biasanya salah ketik, atau route halaman belum terdaftar.',
                    [
                        'Cek ejaan nama route dengan daftar route yang ada.',
                        'Route halaman berasal dari tabel menus. Pastikan menunya ada, controller-nya valid, dan route_name berakhiran .index. Menu yang dilewati dicatat di log file.',
                        'Route backend (POST, PUT, DELETE, AJAX) harus ditulis manual di routes/web.php dengan nama berawalan prefix menu pemiliknya.',
                        'Jika route baru ditambahkan lewat tinker, bersihkan cache route dinamis.',
                    ],
                    ['php artisan route:list --name='.Str::before($m[1], '.'), 'grep "Route dinamis dilewati" storage/logs/laravel.log | tail -5', 'php artisan cache:forget menus.routes'],
                );
            },

            // Parameter route kurang
            static function (array $c): ?array {
                if (preg_match('/Missing required parameter for \[Route: ([^\]]+)\].*?\[Missing parameter: ([^\]]+)\]/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Parameter \"{$m[2]}\" tidak dikirim ke route \"{$m[1]}\"",
                    'Route butuh parameter di alamatnya, tetapi route(...) dipanggil tanpa nilainya atau dengan nilai null.',
                    [
                        "Cek pemanggilan route('{$m[1]}', ...) dan pastikan parameter {$m[2]} diisi, misalnya dengan model atau id.",
                        'Jika nilainya berasal dari variabel, pastikan tidak null (misalnya data yang tidak ditemukan atau relasi kosong).',
                    ],
                );
            },

            // View tidak ada
            static function (array $c): ?array {
                if (preg_match('/View \[([^\]]+)\] not found/', $c['message'], $m) !== 1) {
                    return null;
                }

                $path = 'resources/views/'.str_replace('.', '/', $m[1]).'.blade.php';

                return self::advice(
                    "View \"{$m[1]}\" tidak ditemukan",
                    'Nama view memakai notasi titik yang diterjemahkan menjadi path file. File tersebut tidak ada pada path itu.',
                    [
                        "Pastikan file ada di {$path}.",
                        'Periksa huruf besar dan kecil pada nama folder dan file. Linux membedakannya, Windows tidak, jadi kode yang jalan di Windows bisa gagal di server.',
                        'Pastikan ekstensinya .blade.php dan file ikut ter-deploy.',
                    ],
                    ['php artisan view:clear'],
                );
            },

            // Method pada nilai bukan objek
            static function (array $c): ?array {
                if (preg_match('/Call to a member function (\w+)\(\) on (\w+)/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Memanggil {$m[1]}() pada nilai {$m[2]}",
                    "Variabel yang dipanggil {$m[1]}() berisi {$m[2]}, bukan objek. Penyebab umum: first() atau find() tidak menemukan data, relasi Eloquent kosong, atau auth()->user() dipakai di halaman yang bisa dibuka tanpa login.",
                    [
                        'Buka titik awal pencarian, lalu cari variabel yang dipanggil dengan ->'.$m[1].'().',
                        'Cek isinya dengan dd($variabel) tepat sebelum baris itu, lalu telusuri dari mana nilainya berasal.',
                        'Jika datanya memang boleh tidak ada, pakai null-safe operator ($variabel?->'.$m[1].'()) atau cek if ($variabel) sebelum memanggil.',
                        'Jika datanya wajib ada, pakai firstOrFail() atau findOrFail() agar hasilnya halaman 404 yang jelas, bukan error 500.',
                        "Untuk relasi Eloquent: pastikan foreign key terisi dan relasinya dimuat dengan with('relasi') bila dipakai di banyak baris.",
                    ],
                );
            },

            // Properti pada null
            static function (array $c): ?array {
                if (preg_match('/Attempt to read property "([^"]+)" on (\w+)/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Membaca properti \"{$m[1]}\" dari nilai {$m[2]}",
                    "Objek yang dibaca properti {$m[1]}-nya ternyata {$m[2]}. Biasanya data atau relasi yang diharapkan ada ternyata kosong.",
                    [
                        'Cek variabel di sebelah kiri tanda -> pada titik awal pencarian dengan dd().',
                        'Jika boleh kosong: $variabel?->'.$m[1].' atau $variabel->'.$m[1].' ?? \'default\'.',
                        'Jika wajib ada: gunakan firstOrFail() atau pastikan datanya dibuat lebih dulu.',
                        'Untuk Blade, gunakan optional atau tanda ?-> pada relasi yang bisa kosong.',
                    ],
                );
            },

            // Indeks array pada null
            static function (array $c): ?array {
                if (preg_match('/Trying to access array offset on (?:value of type )?(\w+)/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Mengakses indeks array pada nilai {$m[1]}",
                    "Variabel yang diakses dengan [...] ternyata {$m[1]}, bukan array.",
                    [
                        'Cek variabel itu dengan dd() pada titik awal pencarian.',
                        'Beri nilai cadangan: ($variabel ?? [])[\'key\'] atau Arr::get($variabel, \'key\').',
                        'Telusuri mengapa nilainya kosong: hasil query, respons API, atau input yang tidak dikirim.',
                    ],
                );
            },

            // Key array tidak ada
            static function (array $c): ?array {
                if (preg_match('/Undefined (?:array key|offset) (.+)$/m', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    'Key array '.trim($m[1]).' tidak ada',
                    'Kode membaca key yang tidak ada di array. Biasanya data yang diharapkan tidak dikirim, atau nama key salah ketik.',
                    [
                        'Cek ejaan key dan isi array dengan dd($array) pada titik awal pencarian.',
                        'Jika key boleh tidak ada: $array[\'key\'] ?? \'default\' atau Arr::get($array, \'key\').',
                        'Jika berasal dari input form atau AJAX, pastikan nama field di form sama dengan yang dibaca, dan validasi field tersebut sebagai required.',
                    ],
                );
            },

            // Variabel tidak ada
            static function (array $c): ?array {
                if (preg_match('/Undefined variable \$(\w+)/', $c['message'], $m) !== 1) {
                    return null;
                }

                $steps = [
                    'Cek ejaan nama variabel dan pastikan sudah diisi sebelum baris yang error.',
                    'Variabel di dalam closure harus dimasukkan lewat use ($'.$m[1].') atau memakai arrow function.',
                ];

                if (str_contains($c['message'], '(View:') || str_contains($c['file'], 'storage/framework/views/')) {
                    array_unshift($steps, 'Di Blade: kirim variabel dari controller dengan view(\'halaman\', [\''.$m[1].'\' => $nilai]) atau compact(\''.$m[1].'\').');
                }

                return self::advice(
                    'Variabel $'.$m[1].' belum didefinisikan',
                    'Variabel dipakai sebelum diberi nilai, atau tidak terjangkau dari tempat ia dipakai.',
                    $steps,
                );
            },

            // Properti tidak ada
            static function (array $c): ?array {
                if (preg_match('/Undefined property: (.+)$/m', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    'Properti '.trim($m[1]).' tidak ada',
                    'Kode membaca properti yang tidak ada pada objek tersebut.',
                    [
                        'Cek ejaan nama properti.',
                        'Untuk model Eloquent: pastikan kolomnya ada di tabel, tidak terlewat dari select(), dan kalau berupa relasi, nama method relasinya benar.',
                        'Properti hasil perhitungan perlu dibuat sebagai accessor di model.',
                    ],
                );
            },

            // Method tidak ada
            static function (array $c): ?array {
                if (preg_match('/Call to undefined method ([^\s]+?)::(\w+)\(\)/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Method {$m[2]}() tidak ada di {$m[1]}",
                    'Kode memanggil method yang tidak didefinisikan pada class tersebut.',
                    [
                        'Cek ejaan nama method, termasuk huruf besar dan kecil.',
                        'Pastikan class yang dipakai benar (cek use di bagian atas file dan namespace-nya).',
                        'Untuk Eloquent: method hanya bisa dipanggil pada objek yang tepat. Builder (setelah where) berbeda dengan Model, dan Collection berbeda dengan Model. first() menghasilkan Model, get() menghasilkan Collection.',
                        'Jika method memang belum dibuat, tambahkan di class tersebut.',
                    ],
                );
            },

            // Relasi tidak ada
            static function (array $c): ?array {
                if (preg_match('/Call to undefined relationship \[([^\]]+)\] on model \[([^\]]+)\]/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Relasi \"{$m[1]}\" tidak ada di model ".class_basename($m[2]),
                    'Nama yang dipakai di with(), load(), atau whereHas() tidak punya method relasinya di model.',
                    [
                        "Buka model {$m[2]} dan pastikan ada method {$m[1]}() yang mengembalikan belongsTo, hasMany, dan sejenisnya.",
                        'Cek ejaan dan huruf besar kecil nama relasi.',
                    ],
                );
            },

            // Mass assignment
            static function (array $c): ?array {
                if (preg_match('/Add \[([^\]]+)\] to fillable property to allow mass assignment on \[([^\]]+)\]/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Atribut {$m[1]} tidak boleh diisi massal",
                    'Model menolak atribut yang tidak ada di $fillable saat memakai create(), update(), atau fill().',
                    [
                        "Jika atribut {$m[1]} memang boleh diisi dari form, tambahkan ke \$fillable di model {$m[2]}.",
                        'Jika sengaja tidak boleh (misalnya penanda sistem seperti is_system atau is_super_admin), isi lewat penugasan langsung ($model->atribut = ...) di kode yang tepercaya, bukan dari input user.',
                    ],
                );
            },

            // Class tidak ada
            static function (array $c): ?array {
                $found = preg_match('/Class "([^"]+)" (?:not found|does not exist)/', $c['message'], $m) === 1
                    || preg_match('/Target class \[([^\]]+)\] does not exist/', $c['message'], $m) === 1;

                if (! $found) {
                    return null;
                }

                return self::advice(
                    "Class \"{$m[1]}\" tidak ditemukan",
                    'Class dipakai, tetapi PHP tidak dapat memuatnya. Penyebab umum: namespace atau use salah, nama file berbeda dengan nama class, atau autoload belum diperbarui.',
                    [
                        'Pastikan namespace class dan baris use di file pemakai sama dengan lokasi file sebenarnya.',
                        'Nama file harus sama persis dengan nama class, termasuk huruf besar dan kecil. Linux membedakannya.',
                        'Untuk class dari paket, pastikan paket sudah terpasang di server ini.',
                        'Jika baru menambah class atau paket, perbarui autoload dan bersihkan cache.',
                    ],
                    ['composer dump-autoload', 'php artisan optimize:clear'],
                );
            },

            // Fungsi tidak ada
            static function (array $c): ?array {
                if (preg_match('/Call to undefined function ([^\s(]+)\(\)/', $c['message'], $m) !== 1) {
                    return null;
                }

                $steps = [
                    'Jika fungsi berasal dari ekstensi PHP (misalnya mb_*, gd, intl), pastikan ekstensinya aktif di PHP yang dipakai web server.',
                    'Jika berasal dari paket Composer, pastikan paket terpasang dan jalankan composer install di server ini.',
                    'Periksa ejaan nama fungsi.',
                ];

                if ($m[1] === 'svg') {
                    array_unshift($steps, 'Fungsi svg() berasal dari paket ikon yang dipakai layout Sakti. Paket tersebut belum terpasang.');
                }

                return self::advice(
                    "Fungsi {$m[1]}() tidak ada",
                    'PHP tidak menemukan fungsi tersebut. Biasanya paket atau ekstensi PHP yang dibutuhkan belum terpasang.',
                    $steps,
                    $m[1] === 'svg' ? ['composer require blade-ui-kit/blade-heroicons'] : ['php -m', 'composer install'],
                );
            },

            // TypeError argumen
            static function (array $c): ?array {
                if (preg_match('/Argument #(\d+)(?: \(\$(\w+)\))? must be of type (.+?), (.+?) given/', $c['message'], $m) !== 1) {
                    return null;
                }

                $name = $m[2] !== '' ? " (\${$m[2]})" : '';

                return self::advice(
                    "Argumen #{$m[1]}{$name} bertipe salah",
                    "Fungsi atau method meminta tipe {$m[3]}, tetapi menerima {$m[4]}.",
                    [
                        'Lihat baris pemanggilan di titik awal pencarian dan cek isi argumen dengan dd().',
                        $m[4] === 'null'
                            ? 'Nilai null biasanya berasal dari data yang tidak ditemukan atau input yang tidak dikirim. Tangani kasus kosongnya sebelum memanggil.'
                            : "Ubah nilainya ke tipe yang diminta (cast), atau perbaiki sumber nilai yang salah tipe.",
                        'Jika nilai null memang diperbolehkan, ubah tipe parameter menjadi nullable (?'.$m[3].').',
                        'Data dari request selalu berupa string. Gunakan $request->integer(\'field\') atau cast manual.',
                    ],
                );
            },

            // Argumen kurang
            static function (array $c): ?array {
                if (preg_match('/Too few arguments to function ([^\s]+), (\d+) passed.*?(?:exactly|at least) (\d+) expected/s', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Argumen kurang untuk {$m[1]}",
                    "Fungsi butuh {$m[3]} argumen, tetapi hanya {$m[2]} yang dikirim.",
                    [
                        'Cek semua tempat yang memanggil fungsi ini dan lengkapi argumennya.',
                        'Jika argumen baru ditambahkan ke fungsi, beri nilai bawaan agar pemanggilan lama tidak rusak.',
                        'Pada method controller, urutan parameter route harus cocok dengan parameter method.',
                    ],
                );
            },

            // foreach pada nilai bukan array
            static function (array $c): ?array {
                if (preg_match('/foreach\(\) argument must be of type array\|object, (\w+) given/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "foreach dijalankan pada nilai {$m[1]}",
                    "Variabel yang di-loop berisi {$m[1]}, bukan array atau koleksi. Biasanya hasil query atau data API kosong.",
                    [
                        'Cek variabel itu dengan dd() pada titik awal pencarian.',
                        'Beri nilai cadangan: foreach ($data ?? [] as $item).',
                        'Telusuri mengapa nilainya kosong. Jangan hanya menutupinya jika data seharusnya ada.',
                    ],
                );
            },

            // Array jadi string
            static function (array $c): ?array {
                if (! str_contains($c['message'], 'Array to string conversion')) {
                    return null;
                }

                return self::advice(
                    'Array ditampilkan sebagai teks',
                    'Sebuah array dipakai di tempat yang membutuhkan string, misalnya {{ $array }} di Blade atau penggabungan teks.',
                    [
                        'Cek variabel yang ditampilkan atau digabung pada titik awal pencarian.',
                        'Gunakan implode(\', \', $array) untuk menggabungkan, atau json_encode($array) untuk menampilkan isi.',
                        'Jika yang diharapkan satu nilai, ambil elemen yang tepat, misalnya $array[\'nama\'].',
                    ],
                );
            },

            // Pembagian nol
            static function (array $c): ?array {
                if (! preg_match('/Division by zero|Modulo by zero/', $c['message'])) {
                    return null;
                }

                return self::advice(
                    'Pembagian dengan nol',
                    'Pembagi bernilai 0, biasanya karena jumlah data kosong.',
                    [
                        'Cek penyebut pada titik awal pencarian dan tangani kasus nol, misalnya if ($total > 0) atau $total ?: 1.',
                        'Untuk persentase, tentukan nilai yang masuk akal saat data belum ada (misalnya 0).',
                    ],
                );
            },

            // Izin file
            static function (array $c): ?array {
                if (! preg_match('/Permission denied|could not be opened in append mode|failed to open stream: Permission/i', $c['message'])) {
                    return null;
                }

                return self::advice(
                    'Izin akses file atau folder ditolak',
                    'Proses PHP (user web server) tidak punya izin menulis atau membaca file yang dituju. Biasanya terjadi di storage atau bootstrap/cache setelah perintah artisan dijalankan dengan user lain atau sudo.',
                    [
                        'Cari path yang disebut di pesan, lalu cek pemilik dan izinnya.',
                        'Folder storage dan bootstrap/cache harus bisa ditulis user PHP-FPM. Sesuaikan nama user jika bukan www-data.',
                        'Hindari menjalankan php artisan dengan sudo. Jika terpaksa, jalankan sebagai user web server.',
                        'Jangan memakai chmod 777.',
                    ],
                    [
                        'sudo chown -R www-data:www-data storage bootstrap/cache',
                        'sudo chmod -R ug+rwX storage bootstrap/cache',
                        'sudo -u www-data env HOME=/tmp php artisan optimize:clear',
                    ],
                );
            },

            // File tidak ada
            static function (array $c): ?array {
                if (! preg_match('/No such file or directory|failed to open stream/i', $c['message'])) {
                    return null;
                }

                return self::advice(
                    'File atau folder tidak ditemukan',
                    'Path yang dibuka tidak ada. Penyebab umum: path relatif yang bergantung pada folder kerja, file belum diunggah, atau symlink storage belum dibuat.',
                    [
                        'Cek path yang tertulis di pesan dan pastikan filenya ada di server ini.',
                        'Gunakan helper path absolut: base_path(), storage_path(), public_path(), dan Storage::disk().',
                        'Untuk file di storage/app/public yang diakses lewat web, buat symlink-nya.',
                        'Periksa huruf besar dan kecil nama file. Linux membedakannya.',
                    ],
                    ['php artisan storage:link'],
                );
            },

            // APP_KEY kosong
            static function (array $c): ?array {
                if (! str_contains($c['message'], 'No application encryption key has been specified')) {
                    return null;
                }

                return self::advice(
                    'APP_KEY belum diatur',
                    'Aplikasi membutuhkan kunci enkripsi untuk session dan data terenkripsi, tetapi APP_KEY di .env kosong.',
                    [
                        'Buat kunci, lalu bersihkan cache konfigurasi.',
                        'Jangan mengganti APP_KEY di server yang sudah berjalan tanpa alasan: semua session dan data terenkripsi menjadi tidak terbaca.',
                    ],
                    ['php artisan key:generate', 'php artisan config:clear'],
                );
            },

            // Dekripsi gagal
            static function (array $c): ?array {
                if (! preg_match('/The payload is invalid|The MAC is invalid/', $c['message'])) {
                    return null;
                }

                return self::advice(
                    'Data terenkripsi tidak dapat dibaca',
                    'Cookie atau data terenkripsi dibuat dengan APP_KEY yang berbeda dari yang sekarang aktif, atau datanya rusak.',
                    [
                        'Pastikan APP_KEY di .env sama dengan yang dipakai saat data dibuat, terutama setelah deploy atau pindah server.',
                        'Jika kunci memang diganti, hapus cookie browser dan data terenkripsi lama (session dan token "Ingat saya" tidak berlaku lagi).',
                        'Jika memakai beberapa server, semuanya harus memakai APP_KEY yang sama.',
                    ],
                    ['php artisan config:clear'],
                );
            },

            // Memori habis
            static function (array $c): ?array {
                if (preg_match('/Allowed memory size of (\d+) bytes exhausted/', $c['message'], $m) !== 1) {
                    return null;
                }

                $mb = (int) round(((int) $m[1]) / 1048576);

                return self::advice(
                    "Memori PHP habis (batas {$mb} MB)",
                    'Proses memuat terlalu banyak data ke memori, atau ada perulangan atau rekursi tanpa henti.',
                    [
                        'Cari query yang memakai get() atau all() pada tabel besar, lalu ganti dengan paginate(), chunk(), atau cursor().',
                        'Pilih kolom yang dibutuhkan saja dengan select(), dan hindari memuat relasi yang tidak dipakai.',
                        'Periksa perulangan atau rekursi yang tidak pernah berhenti.',
                        'Menaikkan memory_limit hanya penutup sementara, lakukan setelah penyebabnya diperbaiki.',
                    ],
                );
            },

            // Waktu eksekusi
            static function (array $c): ?array {
                if (preg_match('/Maximum execution time of (\d+) seconds? exceeded/', $c['message'], $m) !== 1) {
                    return null;
                }

                return self::advice(
                    "Proses melebihi batas waktu {$m[1]} detik",
                    'Request berjalan terlalu lama. Penyebab umum: query lambat, memanggil layanan luar yang tidak merespons, atau perulangan yang berat.',
                    [
                        'Cari bagian yang paling lama: query tanpa index, loop dengan query di dalamnya (N+1), atau panggilan HTTP ke layanan luar.',
                        'Gunakan EXPLAIN pada query yang berat dan tambahkan index pada kolom yang dipakai where dan join.',
                        'Pekerjaan berat sebaiknya dipindah ke antrean (queue), bukan dijalankan dalam request.',
                        'Naikkan max_execution_time dan batas waktu web server hanya setelah penyebabnya jelas.',
                    ],
                );
            },

            // HTTP client / cURL
            static function (array $c): ?array {
                $curl = preg_match('/cURL error (\d+)/', $c['message'], $m) === 1;

                if (! $curl && ! str_contains($c['class'], 'Http\\Client\\ConnectionException')) {
                    return null;
                }

                $meaning = [
                    '6'  => 'nama host tidak dapat diterjemahkan (masalah DNS)',
                    '7'  => 'tidak dapat terhubung ke host atau port tujuan',
                    '28' => 'waktu tunggu habis (timeout)',
                    '35' => 'jabat tangan SSL gagal',
                    '60' => 'sertifikat SSL tidak dipercaya',
                ][$m[1] ?? ''] ?? 'koneksi ke layanan luar gagal';

                return self::advice(
                    'Koneksi ke layanan luar gagal',
                    'Server tidak dapat menghubungi alamat tujuan: '.$meaning.'.',
                    [
                        'Coba dari server aplikasi dengan curl untuk memastikan alamat dapat dijangkau.',
                        'Jika server berada di belakang firewall, izinkan koneksi keluar ke host dan port tujuan.',
                        'Periksa alamat tujuan dan pengaturan proxy.',
                        'Atur batas waktu yang masuk akal, misalnya Http::timeout(10), dan tangani kegagalan layanan luar dengan pesan yang jelas.',
                        'Untuk masalah sertifikat, pasang sertifikat yang benar. Jangan mematikan verifikasi SSL di produksi.',
                    ],
                    ['curl -v https://alamat-tujuan'],
                );
            },

            // Email
            static function (array $c): ?array {
                if (! str_contains($c['class'], 'TransportException') && ! str_contains($c['message'], 'Connection could not be established')) {
                    return null;
                }

                return self::advice(
                    'Pengiriman email gagal',
                    'Aplikasi tidak dapat terhubung ke server email (SMTP).',
                    [
                        'Periksa pengaturan MAIL_* di .env: host, port, enkripsi, username, dan password.',
                        'Pastikan firewall mengizinkan koneksi keluar ke port SMTP.',
                        'Setelah mengubah .env, bersihkan cache konfigurasi.',
                    ],
                    ['php artisan config:clear', 'nc -vz HOST_SMTP 587'],
                );
            },

            // Syntax error
            static function (array $c): ?array {
                if (! str_contains($c['class'], 'ParseError') && ! str_contains($c['message'], 'syntax error')) {
                    return null;
                }

                return self::advice(
                    'Kesalahan penulisan kode (syntax error)',
                    'PHP tidak dapat membaca file karena ada tanda baca atau kata kunci yang salah, misalnya titik koma, kurung, atau kutip yang kurang.',
                    [
                        'Buka file dan baris yang disebut. Pesan "unexpected ..." sering menunjuk baris setelah kesalahan sebenarnya, jadi periksa juga baris sebelumnya.',
                        'Periksa kurung, kurung kurawal, dan kutip yang tidak berpasangan.',
                        'Jalankan pemeriksaan syntax pada file tersebut.',
                    ],
                    ['php -l path/ke/file.php'],
                );
            },
        ];
    }
}