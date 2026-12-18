@php
    $format = 'd M Y H:i:s';
    $isUpdate = $log->event === 'updated';
    $isDelete = $log->event === 'deleted';

    $heading = match ($log->event) {
        'updated'  => 'Perubahan data',
        'created'  => 'Data yang ditambahkan',
        'deleted'  => 'Data yang dihapus',
        default    => 'Pemulihan data',
    };

    // Nilai tampil, dan apakah kosong (untuk gaya)
    $text = fn (?array $cell): string => $cell['text'] ?? '—';
    $blank = fn (?array $cell): bool => $cell === null || $cell['empty'];
@endphp
<x-layouts.app title="Detail Aktivitas" :subtitle="'#'.$log->id.' · '.$log->created_at?->translatedFormat($format)">
    @push('styles')
        @vite('resources/css/pages/log-activity.css')
    @endpush

    <x-slot:actions>
        <a href="{{ route('log-activity.index') }}" class="btn btn-secondary">
            {{ svg('heroicon-o-arrow-left', 'size-4') }}
            Kembali
        </a>
    </x-slot:actions>

    <div class="detail-grid">
        <div class="detail-main">
            {{-- Ringkasan --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Ringkasan</h2>
                    <span class="badge {{ $meta['badge'] }}">
                        {{ svg('heroicon-o-'.$meta['icon'], 'size-3') }}
                        {{ $meta['label'] }}
                    </span>
                </div>

                <div class="card-body">
                    <dl class="meta-list">
                        <div>
                            <dt>Waktu</dt>
                            <dd>{{ $log->created_at?->translatedFormat('l, '.$format) }}
                                <span class="text-xs text-slate-400">({{ $log->created_at?->diffForHumans() }})</span>
                            </dd>
                        </div>

                        <div>
                            <dt>Pelaku</dt>
                            <dd>
                                @if ($causer)
                                    {{ $causer->name }} <span class="mono text-slate-500">({{ $causer->username }})</span>
                                @elseif ($log->user_id)
                                    User #{{ $log->user_id }} <span class="text-slate-500">(tidak ditemukan)</span>
                                @else
                                    Sistem <span class="text-xs text-slate-500">(seeder, tinker, atau artisan)</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>Modul</dt>
                            <dd class="inline-flex items-center gap-1.5">
                                {{ svg('heroicon-o-'.$typeIcon, 'size-4 text-slate-500') }}
                                {{ $typeLabel }}
                            </dd>
                        </div>

                        <div>
                            <dt>Data</dt>
                            <dd>
                                {{ $title ?? 'Data #'.$log->subject_id }}
                                <span class="mono text-slate-500">(ID {{ $log->subject_id }})</span>
                            </dd>
                            @if ($title === null)
                                <p class="mt-1 text-xs text-slate-500">Data ini sudah tidak ada atau modulnya tidak terdaftar di katalog.</p>
                            @endif
                        </div>

                        <div>
                            <dt>Alamat IP</dt>
                            <dd class="mono">{{ $log->ip_address ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt>Class</dt>
                            <dd class="mono">{{ $log->subject_type }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Rincian perubahan --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">{{ $heading }}</h2>
                    <p class="text-xs text-slate-500">Password dan token tidak pernah ditampilkan.</p>
                </div>

                @if ($log->event === 'restored')
                    <p class="empty-state">Data dipulihkan dari penghapusan. Tidak ada nilai yang berubah.</p>
                @elseif ($rows === [])
                    <p class="empty-state">Tidak ada rincian nilai yang tercatat untuk aktivitas ini.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table diff-table">
                            <thead>
                                <tr>
                                    <th>Isian</th>
                                    @if ($isUpdate)
                                        <th>Sebelum</th>
                                        <th>Sesudah</th>
                                    @else
                                        <th>Nilai</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="diff-key">{{ $row['label'] }}</td>

                                        @if ($row['type'] === 'list')
                                            {{-- Akses menu: menu yang ditambah, dicabut, dan tetap --}}
                                            <td colspan="{{ $isUpdate ? 2 : 1 }}">
                                                @if ($row['added'])
                                                    <div class="diff-list">
                                                        <span class="diff-list-label">Ditambah</span>
                                                        @foreach ($row['added'] as $name)
                                                            <span class="badge badge-green">{{ $name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($row['removed'])
                                                    <div class="diff-list">
                                                        <span class="diff-list-label">{{ $isDelete ? 'Akses' : 'Dicabut' }}</span>
                                                        @foreach ($row['removed'] as $name)
                                                            <span class="badge badge-red">{{ $name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($row['kept'])
                                                    <div class="diff-list">
                                                        <span class="diff-list-label">Tetap</span>
                                                        @foreach ($row['kept'] as $name)
                                                            <span class="badge badge-gray">{{ $name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if (! $row['added'] && ! $row['removed'] && ! $row['kept'])
                                                    <span class="diff-value diff-empty">Kosong</span>
                                                @endif
                                            </td>
                                        @elseif ($row['masked'])
                                            <td colspan="{{ $isUpdate ? 2 : 1 }}">
                                                <span class="badge badge-gray">Disamarkan</span>
                                                <span class="ml-1 text-xs text-slate-500">Nilai tidak ditampilkan demi keamanan.</span>
                                            </td>
                                        @elseif ($isUpdate)
                                            <td><span @class(['diff-value', 'diff-old' => ! $blank($row['old']), 'diff-empty' => $blank($row['old'])])>{{ $text($row['old']) }}</span></td>
                                            <td><span @class(['diff-value', 'diff-new' => ! $blank($row['new']), 'diff-empty' => $blank($row['new'])])>{{ $text($row['new']) }}</span></td>
                                        @else
                                            @php($cell = $isDelete ? $row['old'] : $row['new'])
                                            <td><span @class(['diff-value', 'diff-plain' => ! $blank($cell), 'diff-empty' => $blank($cell)])>{{ $text($cell) }}</span></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="detail-side">
            {{-- Riwayat data yang sama --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Riwayat data ini</h2>
                    <p class="text-xs text-slate-500">{{ $history->count() }} terbaru</p>
                </div>

                <div>
                    @foreach ($history as $item)
                        <a href="{{ route('log-activity.show', $item['log']) }}" class="tl-item"
                           @if ($item['current']) aria-current="true" @endif>
                            <p class="flex flex-wrap items-center justify-between gap-2">
                                <span class="badge {{ $item['meta']['badge'] }}">
                                    {{ svg('heroicon-o-'.$item['meta']['icon'], 'size-3') }}
                                    {{ $item['meta']['label'] }}
                                </span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $item['log']->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </p>
                            <p class="mt-1 text-[13px] text-slate-700">{{ $item['summary'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                oleh {{ $item['causer']?->name ?? ($item['log']->user_id ? 'User #'.$item['log']->user_id : 'Sistem') }}
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>
</x-layouts.app>