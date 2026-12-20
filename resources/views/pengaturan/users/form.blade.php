@php
    $isEdit = $user !== null;
    $selectedRole = (string) old('role_id', $user?->role_id ?? '');
    $isActive = (bool) old('is_active', $isEdit ? $user->is_active : true);

    $subtitle = $isEdit
        ? 'Perbarui akun "'.$user->name.'".'
        : 'Buat akun baru dan tentukan perannya.';
@endphp
<x-layouts.app :title="$isEdit ? 'Ubah User' : 'Tambah User'" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/users.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/users-form.js')
    @endpush

    <form id="user-form" data-employee-search-url="{{ route('users.pegawai') }}" method="POST"
          action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
          novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-0">
                {{ svg('heroicon-o-exclamation-circle', 'mt-0.5 size-5 shrink-0 text-red-500') }}
                <p>Periksa kembali isian Anda. Ada {{ $errors->count() }} kesalahan.</p>
            </div>
        @endif

        @if ($isSelf)
            <div class="alert alert-info mb-0">
                {{ svg('heroicon-o-lock-closed', 'mt-0.5 size-5 shrink-0') }}
                <p>Ini akun Anda sendiri. Role dan status tidak dapat diubah dari sini agar Anda tidak terkunci.</p>
            </div>
        @endif

        <div class="form-columns">
            {{-- Identitas --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Identitas</h2>
                </div>

                <div class="card-body space-y-4">
                    @if (! $isEdit)
                        <div class="relative">
                            <label for="employee-search" class="label">Cari pegawai</label>
                            <input id="employee-search" type="search" class="input mt-1.5"
                                   value="{{ old('name') }}" autocomplete="off"
                                   placeholder="Ketik nama, username, email, atau nomor HP..."
                                   aria-controls="employee-results" aria-autocomplete="list">
                            <input id="source_user_id" name="source_user_id" type="hidden"
                                   value="{{ old('source_user_id') }}">
                            <div id="employee-results" class="employee-results" role="listbox" hidden></div>
                            <p class="field-hint">Pilih satu pegawai. Identitas akan diisi otomatis.</p>
                            @error('source_user_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="name" class="label">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}"
                               maxlength="100" required autocomplete="off" placeholder="Nama lengkap"
                               disabled
                               @class(['input mt-1.5', 'input-error' => $errors->has('name')])>
                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="username" class="label">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user?->username) }}"
                               maxlength="50" required autocomplete="off" autocapitalize="none" spellcheck="false"
                               placeholder="Username" disabled
                               @class(['input mt-1.5 font-mono', 'input-error' => $errors->has('username')])>
                        <p class="field-hint">Dipakai untuk masuk. Huruf kecil, angka, titik, garis bawah, dan tanda hubung.</p>
                        @error('username')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}"
                               maxlength="150" required autocomplete="off" autocapitalize="none"
                               placeholder="Email" disabled
                               @class(['input mt-1.5', 'input-error' => $errors->has('email')])>
                        @error('email')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (! $isEdit)
                        <div>
                            <label for="phone" class="label">Nomor HP</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                                   maxlength="30" class="input mt-1.5" placeholder="Nomor HP" disabled>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Akses dan keamanan --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Akses dan keamanan</h2>
                </div>

                <div class="card-body space-y-4">
                    <div>
                        <label for="role_id" class="label">Role</label>

                        @if ($isSelf)
                            <input id="role_id" type="text" value="{{ $user->role?->name }}" class="input mt-1.5" disabled>
                        @elseif ($roles->isEmpty())
                            <p class="field-error">Belum ada role yang dapat dipilih. Buat dulu di <strong>Pengaturan &gt; Role</strong>.</p>
                        @else
                            <select id="role_id" name="role_id" required
                                    @class(['input mt-1.5', 'input-error' => $errors->has('role_id')])>
                                <option value="">&mdash; Pilih role &mdash;</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($selectedRole === (string) $role->id)>
                                        {{ $role->name }}{{ $role->is_super_admin ? ' (Super Admin)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="field-hint">Role menentukan menu yang dapat dibuka user ini.</p>
                        @endif

                        @error('role_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        @unless ($isSelf)
                            <input type="hidden" name="is_active" value="0">
                        @endunless
                        <label class="flex cursor-pointer items-center gap-2.5 text-[13px] text-slate-700">
                            <input type="checkbox" name="is_active" value="1" class="checkbox"
                                   @checked($isActive) @disabled($isSelf)>
                            Akun aktif
                        </label>
                        <p class="field-hint">Akun nonaktif tidak dapat masuk, dan sesi yang sedang berjalan diakhiri.</p>
                        @error('is_active')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($isEdit)
                        <div class="divider"></div>

                        <div class="divider"></div>
    
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="password" class="label">{{ $isEdit ? 'Password baru' : 'Password' }}</label>
                                <button type="button" class="btn btn-secondary btn-sm" data-generate-password>
                                    {{ svg('heroicon-o-sparkles', 'size-3.5') }}
                                    Buat password acak
                                </button>
                            </div>
    
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   @if (! $isEdit) required @endif
                                   @class(['input mt-1.5 font-mono', 'input-error' => $errors->has('password')])>
    
                            <p class="field-hint">
                                Minimal 8 karakter, mengandung huruf dan angka.
                                @if ($isEdit)
                                    <strong>Kosongkan jika tidak ingin mengubah password.</strong>
                                    Jika diubah, sesi login aktif user ini diakhiri.
                                @endif
                            </p>
    
                            @error('password')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
    
                        <div>
                            <label for="password_confirmation" class="label">Konfirmasi password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" class="input mt-1.5 font-mono">
                        </div>
    
                        <label class="flex cursor-pointer items-center gap-2.5 text-[13px] text-slate-700">
                            <input id="show-password" type="checkbox" class="checkbox">
                            Tampilkan password
                        </label>
    
                        <div id="generated-hint" class="alert alert-warning mb-0" hidden>
                            {{ svg('heroicon-o-exclamation-triangle', 'mt-0.5 size-5 shrink-0') }}
                            <p>Password acak sudah diisi di kedua kolom. <strong>Catat dan sampaikan ke user sekarang.</strong> Password tidak dapat dilihat lagi setelah disimpan.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>
            <button id="submit-btn" type="submit" class="btn btn-primary">
                <span data-label>Simpan</span>
            </button>
        </div>
    </form>
</x-layouts.app>