@php
    $resolved = $log->status === 'resolved';
    $recurring = $log->isRecurring();
    $isCompiledView = str_contains((string) $log->file, 'storage/framework/views/');
    $payloadJson = ! empty($log->payload)
        ? json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : null;
    $format = 'd M Y H:i:s';
@endphp
<x-layouts.app title="Detail Error" :subtitle="'Kode '.$log->code.' · '.class_basename($log->exception_class)">
    @push('styles')
        @vite('resources/css/pages/log-error.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/log-error-show.js')
    @endpush

    <x-slot:actions>
        <a href="{{ route('log-error.index') }}" class="btn btn-secondary">
            {{ svg('heroicon-o-arrow-left', 'size-4') }}
            Kembali
        </a>
        <button type="button" class="btn btn-secondary" data-copy="{{ $summary }}">
            {{ svg('heroicon-o-clipboard-document', 'size-4') }}
            Salin ringkasan
        </button>
    </x-slot:actions>

    <div class="detail-grid">
        <div class="detail-main">
            {{-- Ringkasan --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Ringkasan</h2>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($resolved)
                            <span class="badge badge-green">Selesai</span>
                        @else
                            <span class="badge badge-red">Terbuka</span>
                            @if ($recurring)
                                <span class="badge badge-amber">Kambuh</span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="card-body space-y-4">
                    <div>
                        <p class="label">Jenis error</p>
                        <p class="mt-1 font-mono text-[13px] font-semibold text-slate-900" style="overflow-wrap:anywhere">{{ $log->exception_class }}</p>
                    </div>

                    <div>
                        <p class="label">Pesan</p>
                        <pre class="code-block mt-1">{{ $log->message }}</pre>
                    </div>

                    <dl class="meta-list">
                        <div>
                            <dt>Lokasi error</dt>
                            <dd class="mono">{{ $log->file }}:{{ $log->line }}</dd>
                            @if ($isCompiledView)
                                <p class="mt-1 text-xs text-amber-700">File Blade hasil kompilasi. Lihat bagian "(View: ...)" di pesan untuk file aslinya.</p>
                            @endif
                        </div>

                        <div>
                            <dt>Titik awal pencarian</dt>
                            @if ($origin)
                                <dd class="mono font-semibold text-brand-700">{{ $origin['file'] }}:{{ $origin['line'] }}</dd>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $origin['from'] === 'exception' ? 'Error terjadi langsung di kode aplikasi.' : 'Error terjadi di framework atau paket. Ini kode aplikasi pertama yang memanggilnya.' }}
                                </p>
                            @else
                                <dd class="text-slate-500">Tidak ditemukan pada trace.</dd>
                            @endif
                        </div>

                        <div>
                            <dt>Jumlah kejadian</dt>
                            <dd class="font-semibold tabular-nums">{{ number_format($log->occurrences, 0, ',', '.') }} kali</dd>
                        </div>

                        <div>
                            <dt>Kode error</dt>
                            <dd class="flex items-center gap-1.5">
                                <span class="err-code">{{ $log->code }}</span>
                                <button type="button" class="btn btn-ghost btn-icon" data-copy="{{ $log->code }}" aria-label="Salin kode error">
                                    {{ svg('heroicon-o-clipboard-document', 'size-4') }}
                                </button>
                            </dd>
                        </div>

                        <div>
                            <dt>Pertama kali</dt>
                            <dd>{{ $log->first_seen_at?->translatedFormat($format) }}</dd>
                        </div>

                        <div>
                            <dt>Terakhir</dt>
                            <dd>{{ $log->last_seen_at?->translatedFormat($format) }}
                                <span class="text-xs text-slate-400">({{ $log->last_seen_at?->diffForHumans() }})</span>
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Saran perbaikan --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Saran perbaikan</h2>
                    <span class="badge badge-gray">Petunjuk otomatis</span>
                </div>

                @forelse ($advice['items'] as $item)
                    <article class="advice">
                        <h3 class="advice-title">
                            {{ svg('heroicon-o-light-bulb', 'size-4 shrink-0 text-amber-500') }}
                            {{ $item['title'] }}
                        </h3>
                        <p class="advice-cause">{{ $item['cause'] }}</p>

                        <ol class="advice-steps">
                            @foreach ($item['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>

                        @foreach ($item['commands'] as $command)
                            <div class="cmd">
                                <code>{{ $command }}</code>
                                <button type="button" class="btn btn-ghost btn-icon" data-copy="{{ $command }}" aria-label="Salin perintah">
                                    {{ svg('heroicon-o-clipboard-document', 'size-4') }}
                                </button>
                            </div>
                        @endforeach
                    </article>
                @empty
                    <article class="advice">
                        <p class="advice-cause">Belum ada saran otomatis untuk pola error ini. Gunakan langkah umum di bawah.</p>
                    </article>
                @endforelse

                <article class="advice">
                    <h3 class="advice-title">
                        {{ svg('heroicon-o-command-line', 'size-4 shrink-0 text-brand-600') }}
                        Langkah umum
                    </h3>
                    <ol class="advice-steps">
                        @foreach ($advice['general'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </article>

                <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                    Saran dibuat otomatis dari pola pesan dan jenis error. Anggap sebagai petunjuk awal, bukan jaminan penyebab.
                </p>
            </section>

            {{-- Stack trace --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Stack trace</h2>
                    <p class="text-xs text-slate-500">{{ $frameCount }} frame &middot; kode aplikasi disorot, framework dan paket dilipat</p>
                </div>

                @forelse ($groups as $item)
                    @if ($item['type'] === 'frame')
                        @php($f = $item['frame'])
                        <div class="frame frame-{{ $f['kind'] }}">
                            <span class="frame-num">#{{ $f['n'] }}</span>
                            <div class="frame-body">
                                <p class="frame-file">
                                    {{ $f['file'] }}:{{ $f['line'] }}
                                    @if ($f['kind'] === 'view')
                                        <span class="badge badge-amber">Blade (kompilasi)</span>
                                    @endif
                                </p>
                                <p class="frame-call">{{ $f['call'] }}</p>
                            </div>
                        </div>
                    @else
                        <details class="frame-group">
                            <summary>
                                {{ svg('heroicon-o-chevron-right', 'frame-group-chevron size-3.5') }}
                                {{ count($item['frames']) }} frame dari framework atau paket
                            </summary>

                            @foreach ($item['frames'] as $f)
                                <div class="frame frame-vendor">
                                    <span class="frame-num">#{{ $f['n'] }}</span>
                                    <div class="frame-body">
                                        <p class="frame-file">{{ $f['file'] !== null ? $f['file'].':'.$f['line'] : '[internal function]' }}</p>
                                        <p class="frame-call">{{ $f['call'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </details>
                    @endif
                @empty
                    <p class="empty-state">Trace tidak tersedia.</p>
                @endforelse

                @if ($truncated)
                    <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-amber-700">Trace dipotong karena terlalu panjang. Frame paling bawah tidak ditampilkan.</p>
                @endif
            </section>
        </div>

        <aside class="detail-side">
            {{-- Penanganan --}}
            <section id="handling" class="card" data-url="{{ route('log-error.status', $log) }}">
                <div class="card-header">
                    <h2 class="card-title">Penanganan</h2>
                </div>

                <div class="card-body space-y-3">
                    @if ($resolved)
                        <p class="text-[13px] text-slate-600">
                            Diselesaikan
                            @if ($log->resolver) oleh <strong>{{ $log->resolver->name }}</strong>@endif
                            @if ($log->resolved_at) pada {{ $log->resolved_at->translatedFormat($format) }}@endif.
                        </p>
                    @elseif ($recurring)
                        <div class="alert alert-warning mb-0">
                            {{ svg('heroicon-o-arrow-path', 'mt-0.5 size-5 shrink-0') }}
                            <p>
                                <strong>Kambuh.</strong> Error ini pernah ditandai selesai
                                @if ($log->resolver) oleh {{ $log->resolver->name }}@endif
                                pada {{ $log->resolved_at->translatedFormat($format) }}, tetapi muncul lagi pada
                                {{ $log->last_seen_at?->translatedFormat($format) }}.
                            </p>
                        </div>
                    @endif

                    <div>
                        <label for="note" class="label">Catatan</label>
                        <textarea id="note" rows="4" maxlength="1000" class="input mt-1.5"
                                  placeholder="Contoh: penyebab dan perbaikan, nomor commit...">{{ $log->note }}</textarea>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($resolved)
                            <button type="button" class="btn btn-secondary" data-status-action data-set="open">Buka kembali</button>
                        @else
                            <button type="button" class="btn btn-primary" data-status-action data-set="resolved">Tandai selesai</button>
                        @endif

                        <button type="button" class="btn btn-secondary" data-status-action>Simpan catatan</button>
                    </div>
                </div>
            </section>

            {{-- Konteks kemunculan terakhir --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Konteks kemunculan terakhir</h2>
                </div>

                <div class="card-body">
                    <dl class="kv">
                        <div>
                            <dt>Request</dt>
                            <dd class="mono">{{ $log->method }} {{ $log->url }}</dd>
                        </div>

                        <div>
                            <dt>User</dt>
                            <dd>
                                @if ($log->method === 'CLI')
                                    Konsol (artisan)
                                @elseif ($log->user)
                                    {{ $log->user->name }} <span class="mono text-slate-500">({{ $log->user->username }})</span>
                                @elseif ($log->user_id)
                                    User #{{ $log->user_id }} <span class="text-slate-500">(tidak ditemukan)</span>
                                @else
                                    Tidak login
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>Alamat IP</dt>
                            <dd class="mono">{{ $log->ip_address ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt>Input request</dt>
                            @if ($payloadJson)
                                <dd><pre class="code-block mt-1">{{ $payloadJson }}</pre></dd>
                                <p class="mt-1 text-xs text-slate-500">Isian berkunci password, token, secret, dan sejenisnya sudah disamarkan.</p>
                            @else
                                <dd class="text-slate-500">Tidak ada input.</dd>
                            @endif
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Error lain di file yang sama --}}
            @if ($related->isNotEmpty())
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Error lain di file ini</h2>
                    </div>

                    <ul class="divide-y divide-slate-100">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ route('log-error.show', $item) }}" class="block px-4 py-2.5 hover:bg-slate-50">
                                    <p class="flex items-center justify-between gap-2">
                                        <span class="err-title">{{ class_basename($item->exception_class) }}<span class="text-slate-400">:{{ $item->line }}</span></span>
                                        <span class="badge {{ $item->status === 'resolved' ? 'badge-green' : 'badge-red' }}">{{ $item->status === 'resolved' ? 'Selesai' : 'Terbuka' }}</span>
                                    </p>
                                    <p class="err-message">{{ $item->message }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">&times;{{ number_format($item->occurrences, 0, ',', '.') }} &middot; {{ $item->last_seen_at?->diffForHumans() }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
</x-layouts.app>