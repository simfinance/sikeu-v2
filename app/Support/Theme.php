<?php

namespace App\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Identitas visual aplikasi: favicon, warna tema, dan logo.
 * Mengganti logo cukup dengan menimpa file public/logo.png, tanpa mengubah kode.
 *
 * Halaman error ikut memakai ini, jadi tidak boleh melempar exception.
 */
class Theme
{
    private const DEFAULTS = [
        'primary' => '#4f46e5',
        'accent'  => '#0284c7',
    ];

    /** Isi <head> yang sama untuk semua halaman. Dipanggil lewat direktif @brandHead. */
    public static function head(): string
    {
        try {
            $primary = self::color('primary');
            $accent = self::color('accent');

            $html = '';

            if ($logo = self::logoUrl()) {
                $href = e($logo);

                $html .= '<link rel="icon" type="image/png" href="'.$href.'">'."\n    ";
                $html .= '<link rel="apple-touch-icon" href="'.$href.'">'."\n    ";
            }

            $html .= '<meta name="theme-color" content="'.$primary.'">'."\n    ";
            $html .= '<style>:root{--sakti-primary:'.$primary.';--sakti-accent:'.$accent.';}</style>';

            return $html;
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Logo aplikasi sebagai elemen <img>. Jika public/logo.png tidak ada, tampil ikon perisai.
     * Ukuran diatur class pembungkusnya; $class berisi class Tailwind internal (bukan input user).
     */
    public static function logo(string $class = 'size-full'): Htmlable
    {
        $class = e($class);

        try {
            $url = self::logoUrl();
        } catch (Throwable) {
            $url = null;
        }

        if ($url !== null) {
            return new HtmlString('<img src="'.e($url).'" alt="" class="'.$class.' object-contain">');
        }

        return new HtmlString(
            '<svg aria-hidden="true" class="'.$class.' text-brand-600" viewBox="0 0 24 24" fill="none" '
            .'stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'
            .'<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>'
        );
    }

    /** Alamat logo dengan versi dari waktu ubah file, atau null jika file tidak ada. */
    private static function logoUrl(): ?string
    {
        $path = public_path('logo.png');

        return is_file($path) ? asset('logo.png').'?v='.filemtime($path) : null;
    }

    /** Ambil warna dari config. Selain hex yang valid, pakai warna bawaan. */
    private static function color(string $key): string
    {
        $value = trim((string) config("theme.{$key}", ''));

        return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $value)
            ? $value
            : self::DEFAULTS[$key];
    }
}