<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pelaku</th>
                <th>Aksi</th>
                <th>Data</th>
                <th>Perubahan</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $row)
                @php($log = $row['log'])
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="text-[13px] font-medium text-slate-800">{{ $log->created_at?->translatedFormat('d M Y') }}</p>
                        <p class="font-mono text-xs text-slate-500" title="{{ $log->created_at?->diffForHumans() }}">{{ $log->created_at?->format('H:i:s') }}</p>
                    </td>

                    <td>
                        @if ($row['causer'])
                            <div class="act-who">
                                <span class="avatar">{{ mb_strtoupper(mb_substr($row['causer']->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="act-who-name">{{ $row['causer']->name }}</p>
                                    <p class="act-who-sub">{{ $row['causer']->username }}@if ($log->ip_address) &middot; {{ $log->ip_address }}@endif</p>
                                </div>
                            </div>
                        @elseif ($log->user_id)
                            <p class="text-[13px] text-slate-600">User #{{ $log->user_id }}</p>
                            <p class="act-who-sub">tidak ditemukan</p>
                        @else
                            <span class="badge badge-gray" title="Tanpa login: perubahan lewat seeder, tinker, atau artisan">Sistem</span>
                        @endif
                    </td>

                    <td>
                        <span class="badge {{ $row['meta']['badge'] }}">
                            {{ svg('heroicon-o-'.$row['meta']['icon'], 'size-3') }}
                            {{ $row['meta']['label'] }}
                        </span>
                    </td>

                    <td>
                        <span class="act-type">
                            {{ svg('heroicon-o-'.$row['icon'], 'size-3.5') }}
                            {{ $row['type'] }}
                        </span>
                        <p class="act-title">{{ $row['title'] ?? 'Data #'.$log->subject_id }}</p>
                        <p class="act-id">ID {{ $log->subject_id }}</p>
                    </td>

                    <td><p class="act-summary">{{ $row['summary'] }}</p></td>

                    <td>
                        <div class="flex items-center justify-end">
                            <a href="{{ route('log-activity.show', $log) }}" class="btn btn-secondary btn-sm">Detail</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">
                        @if ($filtered)
                            Tidak ada aktivitas yang cocok dengan filter.
                            <button type="button" class="font-medium text-brand-600 hover:underline" data-filter-reset>Reset filter</button>
                        @else
                            Belum ada aktivitas dalam 7 hari terakhir.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links('pagination.sakti') }}