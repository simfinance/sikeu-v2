@php
    $cards = [
        ['key' => 'open',      'label' => 'Terbuka',          'tone' => 'red',   'icon' => 'exclamation-triangle', 'status' => 'open',      'range' => ''],
        ['key' => 'recurring', 'label' => 'Kambuh',           'tone' => 'amber', 'icon' => 'arrow-path',           'status' => 'recurring', 'range' => ''],
        ['key' => 'recent',    'label' => 'Aktif 24 jam',     'tone' => 'brand', 'icon' => 'clock',                'status' => 'open',      'range' => '1d'],
        ['key' => 'resolved',  'label' => 'Selesai',          'tone' => 'green', 'icon' => 'check-circle',         'status' => 'resolved',  'range' => ''],
    ];
@endphp
<x-layouts.app title="Log Error" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/log-error.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/log-error-index.js')
    @endpush

    {{-- Ringkasan: kartu juga berfungsi sebagai pintasan filter --}}
    <div class="stat-grid">
        @foreach ($cards as $card)
            <button type="button" class="stat-card stat-{{ $card['tone'] }}" data-quick
                    data-status="{{ $card['status'] }}" data-range="{{ $card['range'] }}" aria-pressed="false">
                <span class="stat-icon">{{ svg('heroicon-o-'.$card['icon'], 'size-5') }}</span>
                <span class="min-w-0">
                    <span class="stat-value" data-stat-value="{{ $card['key'] }}">{{ number_format($stats[$card['key']], 0, ',', '.') }}</span>
                    <span class="stat-label">{{ $card['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="card">
        {{-- Pencarian dan filter. Dikirim lewat AJAX (URL tidak berubah). Tanpa JavaScript tetap berfungsi sebagai form GET biasa. --}}
        <form id="filter-form" method="GET" action="{{ route('log-error.index') }}"
              data-url="{{ route('log-error.data') }}" class="filter-bar" role="search">
            <div class="filter-search">
                {{ svg('heroicon-o-magnifying-glass', 'filter-search-icon') }}
                <label for="q" class="sr-only">Cari error</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="150"
                       placeholder="Cari kode error, pesan, file, atau URL" autocomplete="off" class="input pl-9">
            </div>

            <div>
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="input w-auto" data-default="open">
                    <option value="open" @selected($filters['status'] === 'open')>Terbuka</option>
                    <option value="recurring" @selected($filters['status'] === 'recurring')>Kambuh</option>
                    <option value="resolved" @selected($filters['status'] === 'resolved')>Selesai</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                </select>
            </div>

            <div>
                <label for="range" class="sr-only">Rentang waktu</label>
                <select id="range" name="range" class="input w-auto" data-default="">
                    <option value="" @selected($filters['range'] === '')>Semua waktu</option>
                    <option value="1d" @selected($filters['range'] === '1d')>24 jam terakhir</option>
                    <option value="7d" @selected($filters['range'] === '7d')>7 hari terakhir</option>
                    <option value="30d" @selected($filters['range'] === '30d')>30 hari terakhir</option>
                </select>
            </div>

            <div>
                <label for="sort" class="sr-only">Urutan</label>
                <select id="sort" name="sort" class="input w-auto" data-default="recent">
                    <option value="recent" @selected($filters['sort'] === 'recent')>Terakhir terjadi</option>
                    <option value="frequent" @selected($filters['sort'] === 'frequent')>Paling sering</option>
                    <option value="newest" @selected($filters['sort'] === 'newest')>Baru muncul</option>
                </select>
            </div>

            <button type="submit" class="btn btn-secondary">Cari</button>
            <button type="button" class="btn btn-ghost" data-filter-reset @unless ($filtered) hidden @endunless>Reset</button>
        </form>

        {{-- Diumumkan ke pembaca layar setiap daftar diperbarui --}}
        <p id="list-status" class="sr-only" role="status" aria-live="polite"></p>

        {{-- Wadah ini tidak pernah diganti; hanya isinya yang diganti oleh JavaScript --}}
        <div id="error-list" data-page="{{ $logs->currentPage() }}">
            @include('pengaturan.log-error._list', [
                'logs'        => $logs,
                'filtered'    => $filtered,
                'fileEntries' => $fileEntries,
                'codeSearch'  => $codeSearch,
            ])
        </div>

        <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
            Tabel ini hanya memuat exception tak terduga. Error database (SQLSTATE, koneksi) dicatat di
            <span class="font-mono">storage/logs/laravel.log</span>; cari dengan kodenya di kolom pencarian.
            Respons 404, 403, 419, 422, 429, dan <span class="font-mono">abort()</span> bukan error program dan tidak dicatat.
        </p>
    </div>
</x-layouts.app>