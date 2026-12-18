<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @brandHead di <head>: favicon, theme-color, dan warna tema dari .env
        Blade::directive('brandHead', fn () => '<?php echo \App\Support\Theme::head(); ?>');
    }
}