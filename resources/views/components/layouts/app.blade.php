@props(['title' => null, 'subtitle' => null, 'actions' => null])
@php
    $user = auth()->user();
    $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    $sidebarTheme = config('theme.sidebar') === 'light' ? 'sidebar-light' : 'sidebar-dark';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="login-url" content="{{ route('login') }}">
    <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @brandHead
    @stack('styles')
</head>
<body class="app-body {{ $sidebarTheme }}">
    <div class="sidebar-overlay" data-sidebar-close></div>

    <x-sidebar />

    <div class="app-main">
        <header class="topbar">
            <button type="button" class="topbar-toggle" data-sidebar-toggle
                    aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
                {{ svg('heroicon-o-bars-3', 'size-5') }}
            </button>

            <a href="{{ route('dashboard') }}" class="topbar-brand">
                <span class="brand-mark">{{ \App\Support\Theme::logo() }}</span>
                <span class="brand-name">{{ config('app.name') }}</span>
            </a>

            {{-- Tanggal dan jam (zona waktu dan bahasa mengikuti APP_TIMEZONE dan APP_LOCALE) --}}
            <p class="topbar-date">
                <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                <span class="topbar-clock" data-clock data-timezone="{{ config('app.timezone') }}" aria-hidden="true">{{ now()->format('H:i:s') }}</span>
                <span>{{ now()->format('T') }}</span>
            </p>

            <div class="user-menu" data-user-menu>
                <button type="button" class="user-menu-btn" data-user-menu-toggle
                        aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">{{ $initial }}</span>
                    <span class="user-meta">
                        <span class="user-name">{{ $user->name }}</span>
                        <span class="user-role">{{ $user->role->name }}</span>
                    </span>
                    {{ svg('heroicon-o-chevron-down', 'size-3.5 text-slate-400') }}
                </button>

                <div class="user-menu-panel" data-user-menu-panel hidden>
                    <div class="user-menu-head">
                        <p class="user-name">{{ $user->name }}</p>
                        <p class="user-role">{{ $user->username }} &middot; {{ $user->role->name }}</p>
                    </div>

                    {{-- BARU: profil dan ganti password --}}
                    <a href="{{ route('profile.edit') }}" class="user-menu-item mt-1.5">
                        {{ svg('heroicon-o-user-circle', 'size-4 text-slate-400') }}
                        Profil &amp; password
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="user-menu-item">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="app-content">
            {{-- Pesan dari server (redirect dengan ->with('success', '...')) --}}
            @foreach (['success' => 'alert-success', 'error' => 'alert-error', 'warning' => 'alert-warning', 'status' => 'alert-info'] as $key => $class)
                @if (session($key))
                    <div role="{{ $key === 'error' ? 'alert' : 'status' }}" class="alert {{ $class }}">
                        {{ session($key) }}
                    </div>
                @endif
            @endforeach

            @if ($title)
                <div class="page-head">
                    <div>
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="page-subtitle">{{ $subtitle }}</p>
                        @endif
                    </div>

                    @if ($actions && $actions->isNotEmpty())
                        <div class="page-actions">{{ $actions }}</div>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>