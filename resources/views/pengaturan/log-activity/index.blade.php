@php
    $cards = [
        ['key' => 'total',   'label' => 'Aktivitas hari ini', 'tone' => 'brand', 'icon' => 'bolt',          'event' => '',        'range' => 'today'],
        ['key' => 'created', 'label' => 'Ditambah hari ini',  'tone' => 'green', 'icon' => 'plus-circle',   'event' => 'created', 'range' => 'today'],
        ['key' => 'updated', 'label' => 'Diubah hari ini',    'tone' => 'amber', 'icon' => 'pencil-square', 'event' => 'updated', 'range' => 'today'],
        ['key' => 'deleted', 'label' => 'Dihapus hari ini',   'tone' => 'red',   'icon' => 'trash',         'event' => 'deleted', 'range' => 'today'],
    ];
@endphp
<x-layouts.app title="Log Aktivitas" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/log-activity.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/log-activity-index.js')
    @endpush

    {{-- Ringkasan hari ini: kartu juga berfungsi sebagai pintasan filter --}}
    <div class="stat-grid">
        @foreach ($cards as $card)
            <button type="button" class="stat-card stat-{{ $card['tone'] }}" data-quick
                    data-event="{{ $card['event'] }}" data-range="{{ $card['range'] }}" aria-pressed="false">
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
        <form id="filter-form" method="GET" action="{{ route('log-activity.index') }}"
              data-url="{{ route('log-activity.data') }}" class="filter-bar" role="search">
            <div class="filter-search">
                {{ svg('heroicon-o-magnifying-glass', 'filter-search-icon') }}
                <label for="q" class="sr-only">Cari aktivitas</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="100"
                       placeholder="Cari pelaku, IP, nama data, atau ID" autocomplete="off" class="input pl-9">
            </div>

            <div>
                <label for="event" class="sr-only">Aksi</label>
                <select id="event" name="event" class="input w-auto" data-default="">
                    <option value="" @selected($filters['event'] === '')>Semua aksi</option>
                    <option value="created" @selected($filters['event'] === 'created')>Ditambah</option>
                    <option value="updated" @selected($filters['event'] === 'updated')>Diubah</option>
                    <option value="deleted" @selected($filters['event'] === 'deleted')>Dihapus</option>
                    <option value="restored" @selected($filters['event'] === 'restored')>Dipulihkan</option>
                </select>
            </div>

            <div>
                <label for="type" class="sr-only">Modul</label>
                <select id="type" name="type" class="input w-auto" data-default="">
                    <option value="" @selected($filters['type'] === '')>Semua modul</option>
                    @foreach ($types as $class => $label)
                        <option value="{{ $class }}" @selected($filters['type'] === $class)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="range" class="sr-only">Rentang waktu</label>
                <select id="range" name="range" class="input w-auto" data-default="7d">
                    <option value="today" @selected($filters['range'] === 'today')>Hari ini</option>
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
        <div id="activity-list" data-page="{{ $logs->currentPage() }}">
            @include('pengaturan.log-activity._list', ['logs' => $logs, 'filtered' => $filtered])
        </div>

        <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
            Log ini mencatat penambahan, perubahan, dan penghapusan data yang dilakukan lewat model.
            Perubahan massal lewat query langsung tidak tercatat. Password dan token tidak pernah ditampilkan.
        </p>
    </div>
</x-layouts.app>