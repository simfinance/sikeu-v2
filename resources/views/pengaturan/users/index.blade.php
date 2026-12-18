<x-layouts.app title="User" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/users.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/users-index.js')
    @endpush

    <x-slot:actions>
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            {{ svg('heroicon-o-plus', 'size-4') }}
            Tambah User
        </a>
    </x-slot:actions>

    <div class="card">
        {{-- Pencarian dan filter. Dikirim lewat AJAX (URL tidak berubah). Tanpa JavaScript tetap berfungsi sebagai form GET biasa. --}}
        <form id="filter-form" method="GET" action="{{ route('users.index') }}"
              data-url="{{ route('users.data') }}" class="filter-bar" role="search">
            <div class="filter-search">
                {{ svg('heroicon-o-magnifying-glass', 'filter-search-icon') }}
                <label for="q" class="sr-only">Cari user</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" maxlength="100"
                       placeholder="Cari nama, username, atau email" autocomplete="off" class="input pl-9">
            </div>

            <div>
                <label for="role" class="sr-only">Filter role</label>
                <select id="role" name="role" class="input w-auto">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected($filters['role'] === (int) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="sr-only">Filter status</label>
                <select id="status" name="status" class="input w-auto">
                    <option value="">Semua status</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <button type="submit" class="btn btn-secondary">Cari</button>
            <button type="button" class="btn btn-ghost" data-filter-reset @unless ($filtered) hidden @endunless>Reset</button>
        </form>

        {{-- Diumumkan ke pembaca layar setiap daftar diperbarui --}}
        <p id="list-status" class="sr-only" role="status" aria-live="polite"></p>

        {{-- Wadah ini tidak pernah diganti; hanya isinya yang diganti oleh JavaScript --}}
        <div id="user-list" data-page="{{ $users->currentPage() }}">
            @include('pengaturan.users._list', ['users' => $users, 'filtered' => $filtered])
        </div>
    </div>
</x-layouts.app>