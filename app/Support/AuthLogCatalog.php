<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Nama tampilan untuk Log Auth: jenis kejadian dan perangkat (diurai dari user agent).
 * Pengurai user agent bersifat perkiraan berbasis pola umum. Hasilnya petunjuk, bukan identitas pasti.
 */
class AuthLogCatalog
{
    /** Jenis kejadian yang dikenal, urutannya dipakai di filter. */
    public const EVENTS = ['login', 'login_failed', 'lockout', 'logout', 'password_reset'];

    /** Alat otomatis (bukan browser). Percobaan login lewat skrip biasanya bukan manusia. */
    private const TOOLS = [
        '#curl/#i'                                 => 'curl',
        '#wget/#i'                                 => 'Wget',
        '#python-requests|python-urllib|aiohttp#i' => 'Python',
        '#postman#i'                               => 'Postman',
        '#insomnia#i'                              => 'Insomnia',
        '#httpie#i'                                => 'HTTPie',
        '#okhttp#i'                                => 'OkHttp',
        '#go-http-client#i'                        => 'Go HTTP client',
        '#^java/|apache-httpclient#i'              => 'Java',
        '#libwww|lwp::#i'                          => 'Perl',
        '#scrapy#i'                                => 'Scrapy',
        '#bot|crawl|spider|slurp#i'                => 'Bot',
    ];

    /** [pola, nama]. Pola pertama yang cocok menang, jadi urutan penting (Edge dan Opera memuat kata "Chrome"). */
    private const BROWSERS = [
        ['#(?:Edg|EdgA|EdgiOS|Edge)/(\d+)#', 'Edge'],
        ['#(?:OPR|Opera)/(\d+)#', 'Opera'],
        ['#SamsungBrowser/(\d+)#', 'Samsung Internet'],
        ['#(?:Firefox|FxiOS)/(\d+)#', 'Firefox'],
        ['#(?:Chrome|CriOS)/(\d+)#', 'Chrome'],
        ['#Version/(\d+)[^ ]* (?:Mobile/\S+ )?Safari/#', 'Safari'],
        ['#(?:MSIE |Trident/.*rv:)(\d+)#', 'Internet Explorer'],
    ];

    /** [pola, nama, memakai versi]. Android harus sebelum Linux, iOS sebelum macOS (UA iOS memuat "Mac OS X"). */
    private const SYSTEMS = [
        ['#Windows Phone#', 'Windows Phone', false],
        ['#Windows NT#', 'Windows', false],
        ['#Android (\d+)#', 'Android', true],
        ['#(?:iPhone|iPad|iPod).*?OS (\d+)#', 'iOS', true],
        ['#Mac OS X#', 'macOS', false],
        ['#CrOS#', 'ChromeOS', false],
        ['#Linux#', 'Linux', false],
    ];

    /** @return array{label: string, badge: string, icon: string} */
    public static function event(string $event): array
    {
        return match ($event) {
            'login'          => ['label' => 'Login berhasil', 'badge' => 'badge-green', 'icon' => 'check-circle'],
            'login_failed'   => ['label' => 'Login gagal', 'badge' => 'badge-red', 'icon' => 'x-circle'],
            'lockout'        => ['label' => 'Terkunci', 'badge' => 'badge-amber', 'icon' => 'lock-closed'],
            'logout'         => ['label' => 'Logout', 'badge' => 'badge-gray', 'icon' => 'arrow-left-circle'],
            'password_reset' => ['label' => 'Reset password', 'badge' => 'badge-brand', 'icon' => 'key'],
            default          => ['label' => Str::headline($event), 'badge' => 'badge-gray', 'icon' => 'bolt'],
        };
    }

    /**
     * @return array{browser: string, os: string|null, device: string, automated: bool, label: string}
     */
    public static function agent(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return ['browser' => 'Tidak diketahui', 'os' => null, 'device' => 'Tidak diketahui', 'automated' => false, 'label' => 'Tidak diketahui'];
        }

        foreach (self::TOOLS as $pattern => $name) {
            if (preg_match($pattern, $ua) === 1) {
                return ['browser' => $name, 'os' => null, 'device' => 'Otomatis', 'automated' => true, 'label' => $name];
            }
        }

        $browser = self::detect(self::BROWSERS, $ua) ?? 'Browser lain';
        $os = self::detect(self::SYSTEMS, $ua);

        $device = match (true) {
            preg_match('/iPad|Tablet/i', $ua) === 1,
            str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile') => 'Tablet',
            preg_match('/Mobi|iPhone|iPod|Android/i', $ua) === 1          => 'Ponsel',
            default                                                       => 'Desktop',
        };

        return [
            'browser'   => $browser,
            'os'        => $os,
            'device'    => $device,
            'automated' => false,
            'label'     => $browser.($os !== null ? ' · '.$os : ''),
        ];
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2?: bool}>  $candidates
     */
    private static function detect(array $candidates, string $ua): ?string
    {
        foreach ($candidates as $candidate) {
            if (preg_match($candidate[0], $ua, $m) !== 1) {
                continue;
            }

            // Daftar browser selalu memakai versi; daftar sistem hanya jika kolom ketiga true
            $versioned = $candidate[2] ?? true;

            return $candidate[1].($versioned && isset($m[1]) ? ' '.$m[1] : '');
        }

        return null;
    }
}