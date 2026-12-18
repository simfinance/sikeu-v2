@if (! empty($fileEntries))
    <div class="file-hit-panel">
        <div class="file-hit-head">
            {{ svg('heroicon-o-document-text', 'mt-0.5 size-4 shrink-0 text-amber-600') }}
            <p>
                <strong>Kode ini tidak ada di tabel, tetapi ditemukan di file log.</strong>
                Error database memang dicatat di file log Laravel, bukan di tabel Log Error.
            </p>
        </div>

        @foreach ($fileEntries as $entry)
            <div class="file-hit">
                <p class="file-hit-meta">{{ $entry['file'] }}@if ($entry['time']) &middot; {{ $entry['time'] }}@endif</p>
                <pre class="code-block">{{ $entry['text'] }}</pre>
            </div>
        @endforeach
    </div>
@endif

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Error</th>
                <th>Kode</th>
                <th class="text-center">Terjadi</th>
                <th>Terakhir</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                @php
                    $resolved = $log->status === 'resolved';
                    $recurring = $log->isRecurring();
                    $isNew = ! $resolved && ! $recurring && $log->first_seen_at?->gt(now()->subDay());
                @endphp
                <tr @class(['row-resolved' => $resolved]) data-log-id="{{ $log->id }}">
                    <td>
                        <a href="{{ route('log-error.show', $log) }}" class="err-title" title="{{ $log->exception_class }}">{{ class_basename($log->exception_class) }}</a>
                        <p class="err-message">{{ $log->message }}</p>
                        <p class="err-location" title="{{ $log->file }}:{{ $log->line }}">{{ $log->file }}:{{ $log->line }}</p>
                    </td>

                    <td><span class="err-code">{{ $log->code }}</span></td>

                    <td class="text-center"><span class="err-count">&times;{{ number_format($log->occurrences, 0, ',', '.') }}</span></td>

                    <td class="whitespace-nowrap">
                        <span class="text-slate-700" title="{{ $log->last_seen_at?->translatedFormat('d M Y H:i:s') }}">{{ $log->last_seen_at?->diffForHumans() }}</span>
                        <p class="text-xs text-slate-400">Pertama: {{ $log->first_seen_at?->translatedFormat('d M Y') }}</p>
                    </td>

                    <td>
                        <div class="flex flex-wrap items-center gap-1">
                            @if ($resolved)
                                <span class="badge badge-green">Selesai</span>
                            @else
                                <span class="badge badge-red">Terbuka</span>
                                @if ($recurring)
                                    <span class="badge badge-amber" title="Pernah ditandai selesai, tetapi muncul lagi">Kambuh</span>
                                @elseif ($isNew)
                                    <span class="badge badge-brand">Baru</span>
                                @endif
                            @endif
                        </div>
                    </td>

                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('log-error.show', $log) }}" class="btn btn-secondary btn-sm">Detail</a>

                            <button type="button" class="btn btn-ghost btn-sm"
                                    data-error-status
                                    data-url="{{ route('log-error.status', $log) }}"
                                    data-set="{{ $resolved ? 'open' : 'resolved' }}">
                                {{ $resolved ? 'Buka lagi' : 'Selesai' }}
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">
                        @if ($filtered && $codeSearch)
                            Kode tidak ditemukan di tabel maupun di file log.
                            <span class="mt-1 block text-xs text-slate-400">Pencarian di file log hanya membaca 4 MB terakhir dari 3 file log terbaru.</span>
                            <button type="button" class="mt-1 font-medium text-brand-600 hover:underline" data-filter-reset>Reset filter</button>
                        @elseif ($filtered)
                            Tidak ada error yang cocok dengan filter.
                            <button type="button" class="font-medium text-brand-600 hover:underline" data-filter-reset>Reset filter</button>
                        @else
                            Tidak ada error terbuka saat ini.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links('pagination.sakti') }}