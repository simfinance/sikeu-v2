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
<x-layouts.app title="Profil" subtitle="Kelola data akun, password, dan sesi login Anda.">
    @push('styles')
        @vite('resources/css/pages/profile.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/profile.js')
    @endpush

    <div class="detail-grid">
        <div class="detail-main">
            {{-- Data akun --}}
            <section class="card">
                <form method="POST" action="{{ route('profile.update') }}" data-lock novalidate>
                    @csrf
                    @method('PUT')

                    <div class="card-header">
                        <h2 class="card-title">Data akun</h2>
                    </div>

                    <div class="card-body space-y-4">
                        <div>
                            <label for="name" class="label">Nama lengkap</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                                   maxlength="100" required autocomplete="name"
                                   @if ($errors->has('name')) aria-invalid="true" @endif
                                   @class(['input mt-1.5', 'input-error' => $errors->has('name')])>
                            @error('name')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                                   maxlength="150" required autocomplete="email" autocapitalize="none"
                                   @if ($errors->has('email')) aria-invalid="true" @endif
                                   @class(['input mt-1.5', 'input-error' => $errors->has('email')])>
                            @error('email')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="username" class="label">Username</label>
                            <input id="username" type="text" value="{{ $user->username }}" class="input mt-1.5 font-mono" disabled>
                            <p class="field-hint">Username dipakai untuk masuk dan hanya dapat diubah oleh administrator.</p>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><span data-label>Simpan perubahan</span></button>
                    </div>
                </form>
            </section>

            {{-- Ganti password --}}
            <section id="password-card" class="card">
                <form method="POST" action="{{ route('profile.password') }}" data-lock novalidate>
                    @csrf
                    @method('PUT')

                    <div class="card-header">
                        <h2 class="card-title">Ganti password</h2>
                        <p class="text-xs text-slate-500">Sesi di perangkat lain akan diakhiri setelah password diganti.</p>
                    </div>

                    <div class="card-body space-y-4">
                        <div>
                            <label for="current_password" class="label">Password saat ini</label>
                            <input id="current_password" name="current_password" type="password"
                                   autocomplete="current-password" required
                                   @if ($errors->password->has('current_password')) aria-invalid="true" @endif
                                   @class(['input mt-1.5', 'input-error' => $errors->password->has('current_password')])>
                            @error('current_password', 'password')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="label">Password baru</label>
                            <input id="password" name="password" type="password"
                                   autocomplete="new-password" required
                                   @if ($errors->password->has('password')) aria-invalid="true" @endif
                                   @class(['input mt-1.5', 'input-error' => $errors->password->has('password')])>
                            @error('password', 'password')
                                <p class="field-error">{{ $message }}</p>
                            @enderror

                            <ul class="rule-list" aria-live="polite">
                                <li class="rule" data-rule="length" data-ok="false">Minimal 8 karakter</li>
                                <li class="rule" data-rule="letter" data-ok="false">Mengandung huruf</li>
                                <li class="rule" data-rule="number" data-ok="false">Mengandung angka</li>
                                <li class="rule" data-rule="match" data-ok="false">Konfirmasi password cocok</li>
                            </ul>
                        </div>

                        <div>
                            <label for="password_confirmation" class="label">Konfirmasi password baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" required class="input mt-1.5">
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 text-[13px] text-slate-700">
                            <input id="show-password" type="checkbox" class="checkbox">
                            Tampilkan password
                        </label>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><span data-label>Ubah password</span></button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="detail-side">
            {{-- Informasi akun (hanya baca) --}}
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

            {{-- Sesi login --}}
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