@php
    $format = 'd M Y H:i:s';
    $failure = in_array($log->event, ['login_failed', 'lockout'], true);
@endphp
<x-layouts.app title="Detail Log Auth" :subtitle="'#'.$log->id.' · '.$log->created_at?->translatedFormat($format)">
    @push('styles')
        @vite('resources/css/pages/log-auth.css')
    @endpush

    <x-slot:actions>
        <a href="{{ route('log-auth.index') }}" class="btn btn-secondary">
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

                <div class="card-body space-y-4">
                    @if ($note)
                        <div @class(['alert mb-0', 'alert-warning' => $failure, 'alert-info' => ! $failure])>
                            {{ svg($failure ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-information-circle', 'mt-0.5 size-5 shrink-0') }}
                            <p>{{ $note }}</p>
                        </div>
                    @endif

                    <dl class="meta-list">
                        <div>
                            <dt>Waktu</dt>
                            <dd>{{ $log->created_at?->translatedFormat('l, '.$format) }}
                                <span class="text-xs text-slate-400">({{ $log->created_at?->diffForHumans() }})</span>
                            </dd>
                        </div>

                        <div>
                            <dt>Pengguna</dt>
                            <dd>
                                @if ($user)
                                    {{ $user->name }}
                                    @if ($state === 'inactive') <span class="badge badge-amber">Nonaktif</span> @endif
                                    @if ($state === 'deleted') <span class="badge badge-amber">Dihapus</span> @endif
                                @elseif ($log->username)
                                    <span class="badge badge-gray">Tidak dikenal</span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>Username yang dicatat</dt>
                            <dd class="mono">{{ $log->username ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt>Alamat IP</dt>
                            <dd class="mono">{{ $log->ip_address ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt>Perangkat</dt>
                            <dd>
                                {{ $agent['label'] }}
                                @if ($agent['automated'])
                                    <span class="badge badge-red">Otomatis</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>Jenis perangkat</dt>
                            <dd>{{ $agent['device'] }}</dd>
                        </div>
                    </dl>

                    <div>
                        <p class="label">User agent</p>
                        @if ($log->user_agent)
                            <pre class="code-block mt-1">{{ $log->user_agent }}</pre>
                            <p class="mt-1 text-xs text-slate-500">Nama browser dan sistem di atas adalah perkiraan dari teks ini, bukan identitas pasti.</p>
                        @else
                            <p class="mt-1 text-[13px] text-slate-400">Tidak tercatat.</p>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <aside class="detail-side">
            {{-- Kejadian lain dari alamat IP yang sama --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Dari IP yang sama</h2>
                    <p class="text-xs text-slate-500">{{ $log->ip_address ?? 'IP tidak tercatat' }}</p>
                </div>

                @forelse ($sameIp as $item)
                    @php($itemMeta = \App\Support\AuthLogCatalog::event($item->event))
                    <a href="{{ route('log-auth.show', $item) }}" class="rel-item">
                        <p class="flex flex-wrap items-center justify-between gap-2">
                            <span class="badge {{ $itemMeta['badge'] }}">
                                {{ svg('heroicon-o-'.$itemMeta['icon'], 'size-3') }}
                                {{ $itemMeta['label'] }}
                            </span>
                            <span class="font-mono text-[11px] text-slate-500">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </p>
                        <p class="mt-1 font-mono text-xs text-slate-600">{{ $item->username ?? '—' }}</p>
                    </a>
                @empty
                    <p class="empty-state">Tidak ada kejadian lain dari IP ini.</p>
                @endforelse
            </section>

            {{-- Kejadian lain dari username yang sama --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Dari username yang sama</h2>
                    <p class="text-xs text-slate-500">{{ $log->username ?? 'Username tidak tercatat' }}</p>
                </div>

                @forelse ($sameUser as $item)
                    @php($itemMeta = \App\Support\AuthLogCatalog::event($item->event))
                    <a href="{{ route('log-auth.show', $item) }}" class="rel-item">
                        <p class="flex flex-wrap items-center justify-between gap-2">
                            <span class="badge {{ $itemMeta['badge'] }}">
                                {{ svg('heroicon-o-'.$itemMeta['icon'], 'size-3') }}
                                {{ $itemMeta['label'] }}
                            </span>
                            <span class="font-mono text-[11px] text-slate-500">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </p>
                        <p class="mt-1 font-mono text-xs text-slate-600">{{ $item->ip_address ?? '—' }}</p>
                    </a>
                @empty
                    <p class="empty-state">Tidak ada kejadian lain dari username ini.</p>
                @endforelse
            </section>
        </aside>
    </div>
</x-layouts.app>