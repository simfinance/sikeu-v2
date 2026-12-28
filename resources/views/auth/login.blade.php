@php
    $invalid = $errors->any();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/pages/login.css', 'resources/js/pages/login.js'])
    @brandHead
</head>
<body class="relative min-h-dvh overflow-x-hidden bg-slate-200 text-slate-900 antialiased">

    {{-- Dekorasi latar: grid halus dan dua cahaya blur --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="login-bg-grid absolute inset-0"></div>
        <div class="absolute -top-24 -left-24 size-96 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="absolute -right-24 -bottom-24 size-96 rounded-full bg-accent-500/25 blur-3xl"></div>
    </div>

    <main class="relative flex min-h-dvh items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl overflow-hidden rounded-2xl bg-white/70 shadow-xl shadow-brand-700/10 ring-1 ring-slate-900/10 backdrop-blur-xl lg:grid lg:grid-cols-5">

            {{-- Panel kiri (hanya layar lebar) --}}
            <aside class="relative hidden overflow-hidden bg-linear-to-br from-brand-600 via-brand-500 to-accent-600 p-10 text-white lg:col-span-2 lg:flex lg:flex-col lg:justify-between">
                <div aria-hidden="true" class="login-panel-grid absolute inset-0"></div>
                <div aria-hidden="true" class="absolute -right-16 -bottom-16 size-64 rounded-full bg-white/15 blur-2xl"></div>

                <div class="relative">
                    <div class="login-logo">{{ \App\Support\Theme::logo() }}</div>
                    <p class="mt-6 text-3xl font-bold tracking-tight">{{ config('app.name') }}</p>
                    <p class="mt-1 text-sm font-medium tracking-wide text-white/85">Sistem Informasi Keuangan</p>
                    <p class="mt-5 max-w-60 text-sm leading-relaxed text-white/85">Kelola pencatatan dan administrasi transaksi keuangan secara tertib, terpantau, dan terintegrasi.</p>
                </div>

                <ul class="relative space-y-3 text-sm">
                    <li class="login-point">
                        <span class="login-point-icon">{{ svg('heroicon-o-check', 'size-4') }}</span>
                        Pencatatan kas masuk (BKM)
                    </li>
                    <li class="login-point">
                        <span class="login-point-icon">{{ svg('heroicon-o-check', 'size-4') }}</span>
                        Pengelolaan kas keluar (BKK)
                    </li>
                    <li class="login-point">
                        <span class="login-point-icon">{{ svg('heroicon-o-check', 'size-4') }}</span>
                        Kas sementara dan laporan pertanggungjawaban
                    </li>
                    <li class="login-point">
                        <span class="login-point-icon">{{ svg('heroicon-o-check', 'size-4') }}</span>
                        Integrasi pengajuan pencairan dari SAKTI
                    </li>
                </ul>

                <p class="relative font-mono text-xs tracking-wide text-white/70">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            </aside>

            {{-- Panel form --}}
            <section class="relative p-6 sm:p-10 lg:col-span-3">
                <div aria-hidden="true" class="absolute inset-x-0 top-0 h-px bg-linear-to-r from-transparent via-brand-500/60 to-transparent"></div>

                {{-- Identitas ringkas (hanya layar kecil, karena panel kiri disembunyikan) --}}
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="brand-mark size-10">{{ \App\Support\Theme::logo() }}</span>
                    <div>
                        <p class="text-xl font-bold leading-tight tracking-tight text-slate-900">{{ config('app.name') }}</p>
                        <p class="mt-0.5 text-xs font-medium tracking-wide text-slate-500">Sistem Informasi Keuangan</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 font-mono text-xs tracking-widest text-brand-600 uppercase">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex size-full rounded-full bg-brand-500/60 motion-safe:animate-ping"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-brand-500"></span>
                    </span>
                    Selamat datang
                </div>

                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                <p class="mt-1.5 text-sm text-slate-600">Masukkan username dan kata sandi Anda untuk mengakses layanan keuangan SIKEU.</p>

                @if ($invalid)
                    <div role="alert" class="alert alert-error mt-6 mb-0">
                        {{ svg('heroicon-o-exclamation-circle', 'mt-0.5 size-5 shrink-0 text-red-500') }}
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="username" class="label">Username</label>
                        <div class="relative mt-1.5">
                            {{ svg('heroicon-o-user', 'login-field-icon') }}
                            <input id="username" name="username" type="text" value="{{ old('username') }}"
                                   autocomplete="username" autofocus required
                                   @if ($invalid) aria-invalid="true" @endif
                                   placeholder="Masukkan username"
                                   @class(['input', 'h-11 bg-white/80 pl-10', 'input-error' => $invalid])>
                        </div>
                    </div>

                    <div>
                        <label for="password" class="label">Password</label>
                        <div class="relative mt-1.5">
                            {{ svg('heroicon-o-lock-closed', 'login-field-icon') }}
                            <input id="password" name="password" type="password"
                                   autocomplete="current-password" required
                                   @if ($invalid) aria-invalid="true" @endif
                                   placeholder="Masukkan password"
                                   @class(['input', 'h-11 bg-white/80 pr-11 pl-10', 'input-error' => $invalid])>
                            <button id="toggle-password" type="button" class="login-eye"
                                    aria-label="Tampilkan password" aria-pressed="false">
                                <span data-eye>{{ svg('heroicon-o-eye', 'size-5') }}</span>
                                <span data-eye-off class="hidden">{{ svg('heroicon-o-eye-slash', 'size-5') }}</span>
                            </button>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="checkbox">
                        Ingat saya di perangkat ini
                    </label>

                    <button id="submit-btn" type="submit" class="btn btn-primary group h-11 w-full active:scale-[0.99]">
                        <span data-label>Masuk</span>
                        {{ svg('heroicon-o-arrow-right', 'size-4 transition group-hover:translate-x-0.5') }}
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-slate-500">Kesulitan masuk atau lupa kata sandi? Silakan hubungi administrator.</p>
            </section>
        </div>
    </main>
</body>
</html>