@if (! empty($alerts['ips']) || ! empty($alerts['users']))
    <section class="card watch-panel" aria-labelledby="watch-title">
        <div class="card-header">
            <h2 id="watch-title" class="card-title flex items-center gap-2">
                {{ svg('heroicon-o-shield-exclamation', 'size-4 text-amber-500') }}
                Perlu diperhatikan
            </h2>
            <p class="text-xs text-slate-500">Pola login gagal dalam {{ $alerts['window'] }} jam terakhir. Petunjuk awal, bukan kepastian serangan.</p>
        </div>

        <div class="watch-cols">
            <div class="watch-col">
                <h3 class="watch-title">Alamat IP</h3>
                <p class="watch-rule">{{ $alerts['rules']['failed'] }}+ gagal, pernah terkunci, atau mencoba {{ $alerts['rules']['names'] }}+ username berbeda.</p>

                @forelse ($alerts['ips'] as $item)
                    <ul class="watch-list">
                        <li class="watch-item">
                            <div class="min-w-0">
                                <p class="watch-main">
                                    {{ $item['ip'] }}
                                    @if ($item['locked'] > 0)
                                        <span class="badge badge-amber">Terkunci</span>
                                    @endif
                                </p>
                                <p class="watch-sub">
                                    {{ $item['failed'] }} gagal
                                    @if ($item['names'] > 1) &middot; {{ $item['names'] }} username berbeda @endif
                                    &middot; terakhir {{ $item['last']->diffForHumans() }}
                                </p>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" data-alert-filter data-q="{{ $item['ip'] }}">Lihat</button>
                        </li>
                    </ul>
                @empty
                    <p class="mt-2 text-[13px] text-slate-400">Tidak ada.</p>
                @endforelse
            </div>

            <div class="watch-col">
                <h3 class="watch-title">Username</h3>
                <p class="watch-rule">{{ $alerts['rules']['failed'] }}+ percobaan gagal.</p>

                @forelse ($alerts['users'] as $item)
                    <ul class="watch-list">
                        <li class="watch-item">
                            <div class="min-w-0">
                                <p class="watch-main">
                                    {{ $item['username'] }}
                                    @if ($item['registered'])
                                        <span class="badge badge-brand" title="Username ini terdaftar sebagai user">Terdaftar</span>
                                    @else
                                        <span class="badge badge-gray" title="Username ini tidak terdaftar: kemungkinan menebak akun">Tidak dikenal</span>
                                    @endif
                                </p>
                                <p class="watch-sub">
                                    {{ $item['failed'] }} gagal dari {{ $item['ips'] }} IP
                                    &middot; terakhir {{ $item['last']->diffForHumans() }}
                                </p>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" data-alert-filter data-q="{{ $item['username'] }}">Lihat</button>
                        </li>
                    </ul>
                @empty
                    <p class="mt-2 text-[13px] text-slate-400">Tidak ada.</p>
                @endforelse
            </div>
        </div>
    </section>
@endif