
@php
    $isEdit = $role !== null;

    // Setelah validasi gagal, gunakan pilihan terakhir user,
    // termasuk ketika semua menu dikosongkan.
    $selected = array_map(
        'intval',
        (array) (session()->hasOldInput() ? old('menu_ids', []) : $assigned)
    );
@endphp

<x-layouts.app
    :title="$isEdit ? 'Ubah Role' : 'Tambah Role'"
    :subtitle="$isEdit
        ? 'Perbarui role &quot;' . $role->name . '&quot; dan menu yang boleh dibukanya.'
        : 'Buat role baru dan tentukan menu yang boleh dibukanya.'"
>
    @push('styles')
        @vite('resources/css/pages/roles.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/roles-form.js')
    @endpush

    <form
        id="role-form"
        method="POST"
        action="{{ $isEdit ? route('roles.update', $role) : route('roles.store') }}"
        novalidate
    >
        @csrf

        @if ($isEdit)
            @method('PUT')
        @endif

        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-0">
                {{ svg('heroicon-o-exclamation-circle', 'mt-0.5 size-5 shrink-0 text-red-500') }}

                <div>
                    <p>Periksa kembali isian Anda. Ada {{ $errors->count() }} kesalahan.</p>

                    @error('menu_ids')
                        <p class="mt-1">{{ $message }}</p>
                    @enderror

                    @error('menu_ids.*')
                        <p class="mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        @endif

        @if ($isOwnRole && ! $isSuper)
            <div class="alert alert-warning mb-0">
                {{ svg('heroicon-o-exclamation-triangle', 'mt-0.5 size-5 shrink-0') }}

                <p>
                    Ini adalah role Anda sendiri. Akses menu
                    <strong>Role</strong> tidak dapat dicabut agar Anda
                    tidak terkunci dari halaman ini.
                </p>
            </div>
        @endif

        {{-- Informasi role --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Informasi role</h2>

                @if ($isSuper)
                    <span class="badge badge-brand">
                        {{ svg('heroicon-o-lock-closed', 'size-3') }}
                        Super Admin
                    </span>
                @endif
            </div>

            <div class="card-body">
                <div class="max-w-md">
                    <label for="name" class="label">Nama role</label>

                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $role?->name) }}"
                        maxlength="100"
                        required
                        autocomplete="off"
                        placeholder="Contoh: Operator"
                        @class([
                            'input mt-1.5',
                            'input-error' => $errors->has('name'),
                        ])
                    >

                    @error('name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Hak akses menu --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Hak akses menu</h2>

                @unless ($isSuper)
                    <div class="access-toolbar">
                        <p class="text-xs text-slate-500">
                            <strong class="font-mono text-slate-700" data-selected-count>0</strong>
                            dari {{ $totalPages }} menu dipilih
                        </p>

                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            data-select-all
                        >
                            Pilih semua
                        </button>

                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            data-clear-all
                        >
                            Kosongkan
                        </button>
                    </div>
                @endunless
            </div>

            <div class="card-body">
                @if ($isSuper)
                    <div class="alert alert-info mb-0">
                        {{ svg('heroicon-o-lock-closed', 'mt-0.5 size-5 shrink-0') }}

                        <p>
                            Role Super Admin selalu dapat membuka
                            <strong>semua menu</strong> dan melewati
                            pembatasan akses, sehingga akses menu tidak
                            diatur di sini. Hanya namanya yang dapat diubah.
                        </p>
                    </div>
                @elseif (count($sections) === 0)
                    <p class="empty-state">
                        Belum ada halaman menu. Tambahkan dulu di
                        <strong>Pengaturan &gt; Menu</strong>.
                    </p>
                @else
                    <div class="alert alert-warning">
                        {{ svg('heroicon-o-exclamation-triangle', 'mt-0.5 size-5 shrink-0') }}

                        <p>
                            Menu bertanda <strong>Sistem</strong> (Menu dan Role)
                            memungkinkan pemegangnya mengubah hak akses semua role.
                            Berikan hanya ke role yang dipercaya.
                        </p>
                    </div>

                    <label for="access-search" class="sr-only">Cari menu</label>

                    <input
                        id="access-search"
                        type="search"
                        class="input mb-3 max-w-sm"
                        placeholder="Cari menu atau alamat halaman"
                        autocomplete="off"
                    >

                    <div class="access-grid">
                        @foreach ($sections as $section)
                            <div
                                @class([
                                    'access-group',
                                    'access-group-off' => $section['inactive'],
                                ])
                                data-access-group
                                role="group"
                                aria-label="Akses menu grup {{ $section['title'] }}"
                            >
                                <label class="access-group-head">
                                    <input
                                        type="checkbox"
                                        class="checkbox"
                                        data-group-toggle
                                        aria-label="Pilih semua menu di grup {{ $section['title'] }}"
                                    >

                                    <span class="chip-icon">
                                        {{ \App\Support\MenuIcons::render($section['icon'], 'size-4') }}
                                    </span>

                                    <span class="access-group-name">
                                        {{ $section['title'] }}
                                    </span>

                                    @if ($section['inactive'])
                                        <span class="badge badge-amber">Grup nonaktif</span>
                                    @endif

                                    <span class="access-count" data-group-count>
                                        0/{{ $section['pages']->count() }}
                                    </span>
                                </label>

                                <div class="access-pages">
                                    @foreach ($section['pages'] as $page)
                                        <label
                                            class="access-page"
                                            data-access-page
                                            data-search="{{ \Illuminate\Support\Str::lower($page->name . ' ' . $page->uri) }}"
                                        >
                                            <input
                                                type="checkbox"
                                                name="menu_ids[]"
                                                value="{{ $page->id }}"
                                                class="checkbox"
                                                data-page-toggle
                                                @checked(in_array((int) $page->id, $selected, true))
                                            >

                                            <span class="chip-icon">
                                                {{ \App\Support\MenuIcons::render($page->icon, 'size-4') }}
                                            </span>

                                            <span class="access-page-body">
                                                <span class="access-page-name">
                                                    {{ $page->name }}
                                                </span>

                                                <span class="access-page-route">
                                                    /{{ $page->uri }}
                                                </span>
                                            </span>

                                            @if ($page->is_system)
                                                <span class="badge badge-brand">Sistem</span>
                                            @endif

                                            @if (! $page->is_active)
                                                <span class="badge badge-amber">Nonaktif</span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p id="access-empty" class="empty-state" hidden>
                        Tidak ada menu yang cocok dengan pencarian.
                    </p>

                    @error('menu_ids.*')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button id="submit-btn" type="submit" class="btn btn-primary">
                <span data-label>Simpan</span>
            </button>
        </div>
    </form>
</x-layouts.app>
