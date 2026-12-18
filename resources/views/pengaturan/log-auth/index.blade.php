@php
    $cards = [
        ['key' => 'login',   'label' => 'Login berhasil hari ini', 'tone' => 'green', 'icon' => 'check-circle',      'event' => 'login'],
        ['key' => 'failed',  'label' => 'Login gagal hari ini',    'tone' => 'red',   'icon' => 'x-circle',          'event' => 'login_failed'],
        ['key' => 'lockout', 'label' => 'Terkunci hari ini',       'tone' => 'amber', 'icon' => 'lock-closed',       'event' => 'lockout'],
        ['key' => 'logout',  'label' => 'Logout hari ini',         'tone' => 'brand', 'icon' => 'arrow-left-circle', 'event' => 'logout'],
    ];
@endphp
<x-layouts.app title="Log Auth" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/log-auth.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/log-auth-index.js')
    @endpush

    {{-- Pola login gagal berulang (24 jam terakhir). Kosong jika tidak ada yang perlu dilihat. --}}
    <div id="auth-alerts">
        @include('pengaturan.log-auth._alerts', ['alerts' => $alerts])
    </div>

    {{-- Ringkasan hari ini: kartu juga berfungsi sebagai pintasan filter --}}
    <div class="stat-grid">
        @foreach ($cards as $card)
            <button type="button" class="stat-card stat-{{ $card['tone'] }}" data-quick
                    data-event="{{ $card['event'] }}" data-range="today" aria-pressed="false">
                <span class="stat-icon">{{ svg('heroicon-o-'.$card['icon'], 'size-5') }}</span>
                <span class="min-w-0">
                    <span class="stat-value" data-stat-value="{{ $card['key'] }}">{{ number_format($stats[$card['key']], 0, ',', '.') }}</span>
                    <span class="stat-label">{{ $card['label'] }}</span>
                    @if ($card['key'] === 'login')
                        <span class="stat-note"><span data-stat-value="users">{{ number_format($stats['users'], 0, ',', '.') }}</span> pengguna berbeda</span>
                    @endif
                </span>
            </button>
        @endforeach
    </div>

    <div class="card">
        {{-- Pencarian dan filter. Dikirim lewat AJAX (URL tidak berubah). Tanpa JavaScript tetap berfungsi sebagai form GET biasa. --}}
        <form id="filter-form" method="GET" action="{{ route('log-auth.index') }}"
              data-url="{{ route('log-auth.data') }}" class="filter-bar" role="search">
            <div class="filter-search">
                {{ svg('heroicon-o-magnifying-glass', 'filter-search-icon') }}
                <label for="q" class="sr-only">Cari catatan login</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="100"
                       placeholder="Cari username, nama, atau alamat IP" autocomplete="off" class="input pl-9">
            </div>

            <div>
                <label for="event" class="sr-only">Kejadian</label>
                <select id="event" name="event" class="input w-auto" data-default="">
                    <option value="" @selected($filters['event'] === '')>Semua kejadian</option>
                    <option value="login" @selected($filters['event'] === 'login')>Login berhasil</option>
                    <option value="login_failed" @selected($filters['event'] === 'login_failed')>Login gagal</option>
                    <option value="lockout" @selected($filters['event'] === 'lockout')>Terkunci</option>
                    <option value="logout" @selected($filters['event'] === 'logout')>Logout</option>
                    <option value="password_reset" @selected($filters['event'] === 'password_reset')>Reset password</option>
                </select>
            </div>

            <div>
                <label for="range" class="sr-only">Rentang waktu</label>
                <select id="range" name="range" class="input w-auto" data-default="7d">
                    <option value="today" @selected($filters['range'] === 'today')>Hari ini</option>
                    <option value="24h" @selected($filters['range'] === '24h')>24 jam terakhir</option>
                    <option value="7d" @selected($filters['range'] === '7d')>7 hari terakhir</option>
                    <option value="30d" @selected($filters['range'] === '30d')>30 hari terakhir</option>
                    <option value="all" @selected($filters['range'] === 'all')>Semua waktu</option>
                    <option value="custom" @selected($filters['range'] === 'custom')>Rentang tanggal</option>
                </select>
            </div>

            <div data-custom-range class="flex items-center gap-2" @if ($filters['range'] !== 'custom') hidden @endif>
                <label for="from" class="sr-only">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="input w-auto">
                <span class="text-xs text-slate-400">s/d</span>
                <label for="to" class="sr-only">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="input w-auto">
            </div>

            <button type="submit" class="btn btn-secondary">Cari</button>
            <button type="button" class="btn btn-ghost" data-filter-reset @unless ($filtered) hidden @endunless>Reset</button>
        </form>

        {{-- Diumumkan ke pembaca layar setiap daftar diperbarui --}}
        <p id="list-status" class="sr-only" role="status" aria-live="polite"></p>

        {{-- Wadah ini tidak pernah diganti; hanya isinya yang diganti oleh JavaScript --}}
        <div id="auth-list" data-page="{{ $logs->currentPage() }}">
            @include('pengaturan.log-auth._list', ['logs' => $logs, 'filtered' => $filtered])
        </div>

        <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
            Alamat IP dan perangkat dibaca dari permintaan login. Pastikan proxy atau firewall terdaftar di <span class="font-mono">trustProxies</span>
            agar IP asli pengguna yang tercatat. Kejadian <strong>Terkunci</strong> dicatat sekali per menit untuk setiap kombinasi username dan IP.
        </p>
    </div>
</x-layouts.app>