@php
    $format = 'd M Y H:i';

    $deviceIcon = fn (array $agent): string => match (true) {
        $agent['automated']           => 'command-line',
        $agent['device'] === 'Ponsel' => 'device-phone-mobile',
        $agent['device'] === 'Tablet' => 'device-tablet',
        default                       => 'computer-desktop',
    };

    $others = collect($sessions)->where('current', false)->count();
@endphp
<x-layouts.app title="Profil" subtitle="Informasi akun ESA dan sesi login SIKEU.">
    @push('styles')
        @vite('resources/css/pages/profile.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/profile.js')
    @endpush

    <div class="detail-grid">
        <div class="detail-main">
            <section class="card">
                <form method="POST" action="{{ route('profile.update') }}" data-lock novalidate>
                    @csrf
                    @method('PUT')

                    <div class="card-header">
                        <h2 class="card-title">Identitas akun</h2>
                    </div>

                    <div class="card-body space-y-4">
                        <div>
                            <label for="name" class="label">Nama tampilan</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                                   maxlength="100" required
                                   @class(['input mt-1.5', 'input-error' => $errors->has('name')])>
                            @error('name')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                            <p class="field-hint">Nama tampilan SIKEU dapat disesuaikan di sini.</p>
                        </div>

                        <div>
                            <label class="label">Username</label>
                            <input type="text" value="{{ $user->username }}" class="input mt-1.5 font-mono" disabled>
                        </div>

                        <div>
                            <label class="label">Email</label>
                            <input type="text" value="{{ $user->email }}" class="input mt-1.5" disabled>
                        </div>

                        <div class="alert alert-info mb-0">
                            {{ svg('heroicon-o-information-circle', 'mt-0.5 size-5 shrink-0') }}
                            <p>Username, email, dan password bersumber dari ESA. Untuk mengubahnya, silakan gunakan aplikasi ESA. SIKEU hanya mengelola nama tampilan, role, dan status akses aplikasi.</p>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <span data-label>Simpan nama</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="detail-side">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Informasi akun</h2>
                </div>

                <div class="card-body">
                    <dl class="kv">
                        <div>
                            <dt>Role</dt>
                            <dd><span class="badge badge-brand">{{ $user->role?->name ?? '—' }}</span></dd>
                        </div>

                        <div>
                            <dt>Login terakhir</dt>
                            <dd>{{ $user->last_login_at?->translatedFormat($format) ?? 'Belum pernah' }}</dd>
                        </div>

                        <div>
                            <dt>Terdaftar sejak</dt>
                            <dd>{{ $user->created_at?->translatedFormat('d M Y') }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Sesi login</h2>
                    @if ($canListSessions)
                        <p class="text-xs text-slate-500">{{ count($sessions) }} aktif</p>
                    @endif
                </div>

                @if (! $canListSessions)
                    <p class="empty-state">Daftar sesi hanya tersedia jika aplikasi memakai <span class="font-mono">SESSION_DRIVER=database</span>.</p>
                @elseif ($sessions === [])
                    <p class="empty-state">Tidak ada sesi aktif yang terbaca.</p>
                @else
                    @foreach ($sessions as $session)
                        @php($agent = \App\Support\AuthLogCatalog::agent($session['user_agent']))
                        <div @class(['session-item', 'session-current' => $session['current']])>
                            <span class="session-icon">{{ svg('heroicon-o-'.$deviceIcon($agent), 'size-4') }}</span>

                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-1.5 text-[13px] font-medium text-slate-800">
                                    {{ $agent['label'] }}
                                    @if ($session['current'])
                                        <span class="badge badge-green">Perangkat ini</span>
                                    @endif
                                </p>
                                <p class="font-mono text-xs text-slate-500">{{ $session['ip'] ?? '—' }}</p>
                                <p class="text-xs text-slate-400" title="{{ $session['last_activity']->translatedFormat($format) }}">
                                    Aktif {{ $session['last_activity']->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    @endforeach

                    @if ($others > 0)
                        <div class="card-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-end-sessions
                                    data-url="{{ route('profile.sessions.destroy') }}">
                                Keluar dari {{ $others }} perangkat lain
                            </button>
                        </div>
                    @endif
                @endif
            </section>
        </aside>
    </div>
</x-layouts.app>