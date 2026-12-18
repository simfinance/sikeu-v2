@php
    $status = $exception->getStatusCode();
    $headers = $exception->getHeaders();
    $info = \App\Support\ErrorPage::for($status, $headers);
    $errorCode = request()->attributes->get('error_code');
    $retry = min(3600, max(0, (int) (array_change_key_case($headers, CASE_LOWER)['retry-after'] ?? 0)));
    $reloadable = $info['reload'] || $retry > 0;
    $reloadUrl = request()->isMethod('GET') ? request()->fullUrl() : url()->previous();

    // Halaman error tidak boleh ikut error: semua yang bergantung pada session, paket, atau hasil build dibungkus.
    try {
        $loggedIn = auth()->check();
    } catch (\Throwable) {
        $loggedIn = false;
    }

    try {
        $assets = app(\Illuminate\Foundation\Vite::class)([
            'resources/css/app.css',
            'resources/css/pages/error.css',
            'resources/js/pages/error.js',
        ]);
    } catch (\Throwable) {
        $assets = null; // hasil build belum ada: halaman tetap terbaca tanpa gaya
    }

    [$tone, $iconName] = match (true) {
        $status === 401 => ['amber', 'lock-closed'],
        $status === 403 => ['amber', 'shield-exclamation'],
        $status === 404 => ['brand', 'magnifying-glass'],
        $status === 405 => ['amber', 'no-symbol'],
        $status === 419 => ['amber', 'clock'],
        $status === 429 => ['amber', 'hand-raised'],
        $status === 503 => ['brand', 'wrench-screwdriver'],
        $status >= 500  => ['red', 'exclamation-triangle'],
        default         => ['amber', 'exclamation-circle'],
    };

    try {
        $icon = svg('heroicon-o-'.$iconName, 'size-6');
    } catch (\Throwable) {
        $icon = null;
    }

    $happenedAt = now()->translatedFormat('d M Y H:i:s').' '.now()->format('T');
    $report = 'Kode error: '.$errorCode.' | Waktu: '.$happenedAt.' | Aplikasi: '.config('app.name').' | Halaman: /'.ltrim(request()->path(), '/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $info['title'] }} - {{ config('app.name') }}</title>
    {!! $assets !!}
    @brandHead
</head>
<body class="err-body">
    {{-- Dekorasi latar: grid halus dan dua cahaya blur --}}
    <div class="err-bg" aria-hidden="true">
        <div class="err-bg-grid"></div>
        <div class="err-blob-a"></div>
        <div class="err-blob-b"></div>
    </div>

    <main class="err-main">
        <div class="err-wrap">
            <a href="{{ url('/') }}" class="err-brand">
                <span class="brand-mark">{{ \App\Support\Theme::logo() }}</span>
                <span class="err-brand-name">{{ config('app.name') }}</span>
            </a>

            <section class="err-card" data-tone="{{ $tone }}" role="alert">
                <div class="err-head">
                    <span class="err-icon">{{ $icon }}</span>
                    <p class="err-status">{{ $status }}</p>
                </div>

                <h1 class="err-title">{{ $info['title'] }}</h1>
                <p class="err-message">{{ $info['message'] }}</p>
                <p class="err-hint">{{ $info['hint'] }}</p>

                @if ($errorCode)
                    <div class="err-ref">
                        <div class="min-w-0">
                            <p class="err-ref-label">Kode error</p>
                            <p class="err-ref-code">{{ $errorCode }}</p>
                            <p class="err-ref-note">{{ $happenedAt }}. Sebutkan kode dan waktu ini saat melapor ke tim IT.</p>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $report }}">Salin</button>
                    </div>
                @endif

                @yield('extra')

                <div class="err-actions">
                    @if ($reloadable)
                        <a href="{{ $reloadUrl }}" class="btn btn-primary" @if ($retry > 0) data-retry="{{ $retry }}" @endif>Muat ulang halaman</a>
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
                        <a href="{{ $loggedIn ? url('/') : url('/login') }}" class="btn btn-ghost">{{ $loggedIn ? 'Ke Dashboard' : 'Ke halaman login' }}</a>
                    @else
                        <a href="{{ $loggedIn ? url('/') : url('/login') }}" class="btn btn-primary">{{ $loggedIn ? 'Ke Dashboard' : 'Ke halaman login' }}</a>
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
                    @endif
                </div>
            </section>

            <p class="err-foot">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </main>
</body>
</html>