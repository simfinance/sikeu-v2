@php
    $isEdit = $user !== null;
    $selectedRole = (string) old('role_id', $user?->role_id ?? '');
    $isActive = (bool) old('is_active', $isEdit ? $user->is_active : true);
    $needsEsaLink = ! $isEdit || ! $user->esa_user_id;

    $subtitle = $isEdit
        ? 'Kelola role dan status akun "' . $user->name . '".'
        : 'Pilih identitas dari ESA, lalu tentukan role SIKEU.';
@endphp
<x-layouts.app :title="$isEdit ? 'Ubah User' : 'Tambah User'" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/users.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/users-form.js')
    @endpush

    <form id="user-form" method="POST"
          action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
          data-search-url="{{ route('users.esa-search') }}"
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
                <p>Ini akun Anda sendiri. Identitas, role, dan status tidak dapat diubah dari sini.</p>
            </div>
        @endif

        <div class="form-columns">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Identitas dari ESA</h2>
                </div>

                <div class="card-body space-y-4">
                    @if ($needsEsaLink)
                        <div>
                            <label for="esa-user-search" class="label">Cari user ESA</label>
                            <input id="esa-user-search" type="search" class="input mt-1.5"
                                   autocomplete="off" placeholder="Ketik username, nama, email, atau nomor pegawai"
                                   value="{{ old('esa_user_search') }}">
                            <input id="esa_user_id" name="esa_user_id" type="hidden" value="{{ old('esa_user_id') }}">
                            <div id="esa-user-results" class="mt-1 hidden rounded-lg border border-slate-200 bg-white shadow-lg"></div>
                            <p class="field-hint">Pilih satu identitas. Username, email, nama, dan password diambil langsung dari DB_200.</p>
                            @error('esa_user_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="esa-selected" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                            Belum ada identitas ESA yang dipilih.
                        </div>
                    @else
                        <div>
                            <label for="name" class="label">Nama tampilan</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                                   maxlength="100" required
                                   @class(['input mt-1.5', 'input-error' => $errors->has('name')])>
                            @error('name')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                            <p class="field-hint">Nama tampilan SIKEU dapat disesuaikan. Username, email, dan password tetap dikelola melalui ESA.</p>
                        </div>

                        <div>
                            <label class="label">Username</label>
                            <input type="text" value="{{ $user->username }}" class="input mt-1.5 font-mono" disabled>
                        </div>

                        <div>
                            <label class="label">Email</label>
                            <input type="text" value="{{ $user->email }}" class="input mt-1.5" disabled>
                        </div>

                        <p class="field-hint">Identitas dan password bersumber dari ESA dan hanya dapat diubah melalui aplikasi ESA.</p>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Akses SIKEU</h2>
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

                    <div class="alert alert-info mb-0">
                        {{ svg('heroicon-o-shield-check', 'mt-0.5 size-5 shrink-0') }}
                        <p>Password tidak dikelola di SIKEU. Perubahan password dilakukan melalui ESA dan diselaraskan saat user login.</p>
                    </div>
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