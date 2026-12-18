<?php

namespace App\Support;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Daftar controller yang boleh dipilih untuk sebuah menu halaman:
 * turunan Controller di App\Http\Controllers\** yang bisa diinstansiasi dan punya index() publik.
 */
class ControllerCatalog
{
    public const NAMESPACE = 'App\\Http\\Controllers\\';

    /** @return array<int, string> */
    public static function all(): array
    {
        $directory = app_path('Http/Controllers');

        if (! is_dir($directory)) {
            return [];
        }

        $classes = [];

        foreach (File::allFiles($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = Str::replaceLast('.php', '', $file->getRelativePathname());
            $class = self::NAMESPACE.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);

            if (! class_exists($class) || ! is_subclass_of($class, Controller::class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isInstantiable()
                && $reflection->hasMethod('index')
                && $reflection->getMethod('index')->isPublic()) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    /** Nama pendek untuk ditampilkan, tanpa namespace dasar. */
    public static function label(string $class): string
    {
        return Str::after($class, self::NAMESPACE);
    }
}