
@php
    $isEdit = $menu !== null;
    $locked = $isEdit && $menu->is_system;

    $type = old('type', $isEdit ? (blank($menu->route_name) ? 'group' : 'page') : 'page');
    $name = old('name', $menu?->name ?? '');
    $sortOrder = old('sort_order', $menu?->sort_order ?? 10);
    $selectedIcon = (string) old('icon', $menu?->icon ?? '');
    $selectedParent = (string) old('parent_id', $menu?->parent_id ?? '');

    $routeKey = old(
        'route_key',
        ($isEdit && $menu->route_name)
            ? \Illuminate\Support\Str::beforeLast($menu->route_name, '.index')
            : ''
    );

    $uri = old('uri', $menu?->uri ?? '');
    $selectedController = (string) old('controller', $menu?->controller ?? '');
    $isActive = (bool) old('is_active', $isEdit ? $menu->is_active : true);

    $subtitle = $isEdit
        ? 'Perbarui menu "' . $menu->name . '".'
        : 'Buat grup atau halaman baru untuk sidebar.';
@endphp

<x-layouts.app
    :title="$isEdit ? 'Ubah Menu' : 'Tambah Menu'"
    :subtitle="$subtitle"
>
    @push('styles')
        @vite('resources/css/pages/menus.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/menus-form.js')
    @endpush

    <form
        id="menu-form"
        method="POST"
        action="{{ $isEdit ? route('menus.update', $menu) : route('menus.store') }}"
        class="space-y-6"
        novalidate
    >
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

        @if ($locked)
            <div class="alert alert-info mb-0">
                {{ svg('heroicon-o-lock-closed', 'mt-0.5 size-5 shrink-0') }}
                <p>Ini menu sistem. Hanya nama, ikon, dan urutan yang dapat diubah.</p>
            </div>
        @endif

        {{-- Informasi menu --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Informasi menu</h2>
            </div>

            <div class="card-body space-y-5">
                <fieldset>
                    <legend class="label">Jenis menu</legend>

                    <div class="mt-1.5 grid gap-3 sm:grid-cols-2">
                        <label class="type-option">
                            <input
                                type="radio"
                                name="type"
                                value="page"
                                class="sr-only"
                                @checked($type === 'page')
                                @disabled($locked || $hasChildren)
                            >

                            <span class="type-card">
                                {{ svg('heroicon-o-document-text', 'size-6 shrink-0 text-brand-600') }}

                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">Halaman</span>

                                    <span class="block text-xs text-slate-500">
                                        Membuka sebuah halaman aplikasi.
                                        @if ($hasChildren)
                                            Tidak tersedia: menu ini masih punya submenu.
                                        @endif
                                    </span>
                                </span>
                            </span>
                        </label>

                        <label class="type-option">
                            <input
                                type="radio"
                                name="type"
                                value="group"
                                class="sr-only"
                                @checked($type === 'group')
                                @disabled($locked)
                            >

                            <span class="type-card">
                                {{ svg('heroicon-o-folder', 'size-6 shrink-0 text-brand-600') }}

                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">Grup</span>
                                    <span class="block text-xs text-slate-500">
                                        Pengelompok di sidebar, tanpa halaman sendiri.
                                    </span>
                                </span>
                            </span>
                        </label>
                    </div>

                    @error('type')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="label">Nama</label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ $name }}"
                            maxlength="100"
                            required
                            autocomplete="off"
                            placeholder="Contoh: Data Pegawai"
                            @class([
                                'input mt-1.5',
                                'input-error' => $errors->has('name')
                            ])
                        >

                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sort_order" class="label">Urutan</label>

                        <input
                            id="sort_order"
                            name="sort_order"
                            type="number"
                            value="{{ $sortOrder }}"
                            min="0"
                            max="9999"
                            required
                            @class([
                                'input mt-1.5',
                                'input-error' => $errors->has('sort_order')
                            ])
                        >

                        <p class="field-hint">
                            Angka kecil tampil lebih dulu. Angka sama diurutkan menurut waktu dibuat.
                        </p>

                        @error('sort_order')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-page-only>
                        <label for="parent_id" class="label">Induk (grup)</label>

                        <select
                            id="parent_id"
                            name="parent_id"
                            @disabled($locked)
                            @class([
                                'input mt-1.5',
                                'input-error' => $errors->has('parent_id')
                            ])
                        >
                            <option value="">(Tingkat atas, tanpa induk)</option>

                            @foreach ($groups as $group)
                                <option
                                    value="{{ $group->id }}"
                                    @selected($selectedParent === (string) $group->id)
                                >
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>

                        <p class="field-hint">
                            Hanya grup tingkat atas yang dapat menjadi induk (maksimal dua tingkat).
                        </p>

                        @error('parent_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-end">
                        <div>
                            <input type="hidden" name="is_active" value="0">

                            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    class="checkbox"
                                    @checked($isActive)
                                    @disabled($locked)
                                >
                                Menu aktif
                            </label>

                            <p class="field-hint">
                                Menu nonaktif tidak tampil di sidebar dan halamannya tidak dapat dibuka.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Halaman (hanya untuk jenis Halaman) --}}
        <section class="card" data-page-only>
            <div class="card-header">
                <h2 class="card-title">Halaman</h2>
            </div>

            <div class="card-body space-y-5">
                <div>
                    <label for="route_key" class="label">Nama route</label>

                    <div class="mt-1.5 flex">
                        <input
                            id="route_key"
                            name="route_key"
                            type="text"
                            value="{{ $routeKey }}"
                            maxlength="80"
                            autocomplete="off"
                            placeholder="contoh"
                            @disabled($locked)
                            @class([
                                'input min-w-0 flex-1 rounded-r-none font-mono',
                                'input-error' => $errors->has('route_key')
                            ])
                        >

                        <span class="input-suffix">.index</span>
                    </div>

                    <p class="field-hint">
                        Menu ini memiliki semua route berawalan nama ini:
                        <code>contoh.index</code>, <code>contoh.store</code>,
                        <code>contoh.data</code>, dan seterusnya.
                        Route backend manual di <code>routes/web.php</code>
                        wajib memakai awalan ini agar terlindungi.
                    </p>

                    @error('route_key')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="uri" class="label">URI</label>

                    <div class="mt-1.5 flex">
                        <span class="input-prefix">/</span>

                        <input
                            id="uri"
                            name="uri"
                            type="text"
                            value="{{ $uri }}"
                            maxlength="120"
                            autocomplete="off"
                            placeholder="master/contoh"
                            @disabled($locked)
                            @class([
                                'input min-w-0 flex-1 rounded-l-none font-mono',
                                'input-error' => $errors->has('uri')
                            ])
                        >
                    </div>

                    <p class="field-hint">
                        Huruf kecil, angka, <code>-</code>, <code>_</code>,
                        dipisah <code>/</code>.
                        Dari sini hanya route GET halaman (index, create, show, edit)
                        yang terdaftar.
                    </p>

                    @error('uri')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="controller" class="label">Controller</label>

                    <select
                        id="controller"
                        name="controller"
                        @disabled($locked)
                        @class([
                            'input mt-1.5 font-mono',
                            'input-error' => $errors->has('controller')
                        ])
                    >
                        <option value="">&mdash; Pilih controller &mdash;</option>

                        @foreach ($controllers as $class)
                            <option
                                value="{{ $class }}"
                                @selected($selectedController === $class)
                            >
                                {{ \App\Support\ControllerCatalog::label($class) }}
                            </option>
                        @endforeach
                    </select>

                    <p class="field-hint">
                        Daftar diambil otomatis dari <code>app/Http/Controllers</code>
                        (yang punya method <code>index</code>).
                        Gunakan <code>PlaceholderController</code>
                        untuk halaman yang belum dibuat.
                    </p>

                    @error('controller')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Ikon --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Ikon</h2>

                <p class="text-xs text-slate-500">
                    Dipilih:
                    <span id="icon-name" class="font-mono">
                        {{ $selectedIcon !== '' ? $selectedIcon : 'Tanpa ikon' }}
                    </span>
                </p>
            </div>

            <div class="card-body">
                <label for="icon-search" class="sr-only">Cari ikon</label>

                <input
                    id="icon-search"
                    type="search"
                    class="input"
                    placeholder="Cari ikon, contoh: user"
                    autocomplete="off"
                >

                <div class="icon-grid mt-3" role="radiogroup" aria-label="Pilih ikon">
                    <label class="icon-option" data-icon-name="" title="Tanpa ikon">
                        <input
                            type="radio"
                            name="icon"
                            value=""
                            class="sr-only"
                            @checked($selectedIcon === '')
                        >

                        <span class="icon-tile">
                            {{ svg('heroicon-o-no-symbol', 'size-5') }}
                            <span class="sr-only">Tanpa ikon</span>
                        </span>
                    </label>

                    @foreach ($icons as $icon)
                        <label
                            class="icon-option"
                            data-icon-name="{{ $icon }}"
                            title="{{ $icon }}"
                        >
                            <input
                                type="radio"
                                name="icon"
                                value="{{ $icon }}"
                                class="sr-only"
                                @checked($selectedIcon === $icon)
                            >

                            <span class="icon-tile">
                                {{ \App\Support\MenuIcons::render($icon) }}
                                <span class="sr-only">{{ $icon }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('icon')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('menus.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button id="submit-btn" type="submit" class="btn btn-primary">
                <span data-label>Simpan</span>
            </button>
        </div>
    </form>
</x-layouts.app>
