<x-layouts.app title="Menu" subtitle="Kelola struktur menu dan halaman aplikasi. Total {{ $total }} menu.">
    @push('styles')
        @vite('resources/css/pages/menus.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/menus-index.js')
    @endpush

    <x-slot:actions>
        <a href="{{ route('menus.create') }}" class="btn btn-primary">
            {{ svg('heroicon-o-plus', 'size-4') }}
            Tambah Menu
        </a>
    </x-slot:actions>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Halaman</th>
                        <th class="text-center">Urutan</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php($menu = $row['menu'])
                        <tr @class(['row-group' => $row['isGroup'], 'parent-off' => $row['parentOff']])
                            data-menu-id="{{ $menu->id }}"
                            data-parent-id="{{ $menu->parent_id }}"
                            @if ($row['isGroup']) data-menu-group @endif>
                            <td>
                                <div @class(['menu-cell', 'menu-cell-child' => $row['depth'] > 0])>
                                    <span class="menu-icon">{{ \App\Support\MenuIcons::render($menu->icon, 'size-4') }}</span>
                                    <span class="menu-name">{{ $menu->name }}</span>

                                    @if ($row['isGroup'])
                                        <span class="badge badge-gray">Grup</span>
                                    @endif

                                    @if ($menu->is_system)
                                        <span class="badge badge-brand" title="Menu sistem: tidak dapat dihapus atau dinonaktifkan">
                                            {{ svg('heroicon-o-lock-closed', 'size-3') }}
                                            Sistem
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td>
                                @if ($row['isGroup'])
                                    <span class="text-slate-400">&mdash;</span>
                                @else
                                    <p class="route-code">/{{ $menu->uri }}</p>
                                    <p class="route-code route-code-muted">{{ $menu->route_name }} &middot; {{ $row['controllerLabel'] }}</p>
                                    @if ($row['routeMissing'])
                                        <span class="badge badge-red mt-1" title="Controller tidak valid atau route bentrok. Detail ada di storage/logs/laravel.log">
                                            Route tidak terdaftar
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <td class="text-center tabular-nums">{{ $menu->sort_order }}</td>

                            <td>
                                <div class="status-cell">
                                    <button type="button" class="switch" role="switch"
                                            aria-checked="{{ $menu->is_active ? 'true' : 'false' }}"
                                            aria-label="Aktifkan menu {{ $menu->name }}"
                                            data-menu-toggle
                                            data-url="{{ route('menus.toggle', $menu) }}"
                                            @disabled($menu->is_system)>
                                        <span class="switch-knob"></span>
                                    </button>
                                    <span class="status-text">{{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    <span class="badge badge-amber parent-off-badge">Grup nonaktif</span>
                                </div>
                            </td>

                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('menus.edit', $menu) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                    <button type="button" class="btn btn-ghost btn-sm text-red-600 hover:bg-red-50 hover:text-red-700"
                                            data-menu-delete
                                            data-url="{{ route('menus.destroy', $menu) }}"
                                            data-name="{{ $menu->name }}"
                                            @disabled($menu->is_system)>
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Belum ada menu. Klik <strong>Tambah Menu</strong> untuk memulai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            Menu bertanda <strong>Sistem</strong> terkunci agar admin tidak mengunci dirinya sendiri.
            Menonaktifkan grup menyembunyikan dan menutup akses ke seluruh submenunya.
        </p>
    </div>
</x-layouts.app>