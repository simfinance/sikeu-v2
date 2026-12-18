<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Kejadian</th>
                <th>Alamat IP</th>
                <th>Perangkat</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $row)
                @php
                    $log = $row['log'];
                    $failure = in_array($log->event, ['login_failed', 'lockout'], true);
                @endphp
                <tr @class(['row-danger' => $failure])>
                    <td class="whitespace-nowrap">
                        <p class="text-[13px] font-medium text-slate-800">{{ $log->created_at?->translatedFormat('d M Y') }}</p>
                        <p class="font-mono text-xs text-slate-500" title="{{ $log->created_at?->diffForHumans() }}">{{ $log->created_at?->format('H:i:s') }}</p>
                    </td>

                    <td>
                        @if ($row['user'])
                            <div class="auth-who">
                                <span class="avatar">{{ mb_strtoupper(mb_substr($row['user']->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="auth-who-name">{{ $row['user']->name }}</p>
                                    <button type="button" class="pick" data-pick data-q="{{ $row['user']->username }}" title="Filter berdasarkan username ini">{{ $row['user']->username }}</button>
                                </div>
                            </div>
                        @elseif ($log->username)
                            <button type="button" class="pick" data-pick data-q="{{ $log->username }}" title="Filter berdasarkan username ini">{{ $log->username }}</button>
                        @else
                            <span class="text-slate-400">&mdash;</span>
                        @endif

                        {{-- Penjelasan mengapa login gagal, berdasarkan status akun saat ini --}}
                        @if ($failure)
                            @if ($row['state'] === 'unknown')
                                <p class="mt-1"><span class="badge badge-gray" title="Username ini tidak terdaftar sebagai user">Tidak dikenal</span></p>
                            @elseif ($row['state'] === 'inactive')
                                <p class="mt-1"><span class="badge badge-amber" title="Akun ini sekarang nonaktif">Akun nonaktif</span></p>
                            @elseif ($row['state'] === 'deleted')
                                <p class="mt-1"><span class="badge badge-amber" title="Akun ini sudah dihapus">Akun dihapus</span></p>
                            @endif
                        @endif
                    </td>

                    <td>
                        <span class="badge {{ $row['meta']['badge'] }}">
                            {{ svg('heroicon-o-'.$row['meta']['icon'], 'size-3') }}
                            {{ $row['meta']['label'] }}
                        </span>
                    </td>

                    <td>
                        @if ($log->ip_address)
                            <button type="button" class="pick" data-pick data-q="{{ $log->ip_address }}" title="Filter berdasarkan IP ini">{{ $log->ip_address }}</button>
                        @else
                            <span class="text-slate-400">&mdash;</span>
                        @endif
                    </td>

                    <td>
                        <p class="text-[13px] text-slate-700" title="{{ $log->user_agent }}">{{ $row['agent']['label'] }}</p>
                        <p class="flex items-center gap-1.5 text-xs text-slate-400">
                            {{ $row['agent']['device'] }}
                            @if ($row['agent']['automated'])
                                <span class="badge badge-red" title="Permintaan datang dari alat otomatis, bukan browser">Otomatis</span>
                            @endif
                        </p>
                    </td>

                    <td>
                        <div class="flex items-center justify-end">
                            <a href="{{ route('log-auth.show', $log) }}" class="btn btn-secondary btn-sm">Detail</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">
                        @if ($filtered)
                            Tidak ada catatan yang cocok dengan filter.
                            <button type="button" class="font-medium text-brand-600 hover:underline" data-filter-reset>Reset filter</button>
                        @else
                            Belum ada catatan login dalam 7 hari terakhir.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links('pagination.sakti') }}