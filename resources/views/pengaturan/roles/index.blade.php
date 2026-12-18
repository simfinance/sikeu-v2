<x-layouts.app title="Role" subtitle="Atur menu yang boleh dibuka tiap role. Total {{ $roles->count() }} role.">
    @push('styles')
        @vite('resources/css/pages/roles.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/roles-index.js')
    @endpush

    <x-slot:actions>
        <a href="{{ route('roles.create') }}" class="btn btn-primary">
            {{ svg('heroicon-o-plus', 'size-4') }}
            Tambah Role
        </a>
    </x-slot:actions>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Akses menu</th>
                        <th class="text-center">User</th>
                        <th>Dibuat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td>
                                <div class="role-cell">
                                    <span @class(['chip-icon', 'chip-icon-brand' => $role->is_super_admin])>
                                        {{ svg($role->is_super_admin ? 'heroicon-o-key' : 'heroicon-o-shield-check', 'size-4') }}
                                    </span>
                                    <span class="role-name">{{ $role->name }}</span>

                                    @if ($role->is_super_admin)
                                        <span class="badge badge-brand" title="Selalu dapat membuka semua menu dan tidak dapat dihapus">
                                            {{ svg('heroicon-o-lock-closed', 'size-3') }}
                                            Super Admin
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td>
                                @if ($role->is_super_admin)
                                    <span class="badge badge-brand">Semua menu</span>
                                    <p class="mt-1 text-xs text-slate-500">Melewati pembatasan akses.</p>
                                @else
                                    <div class="meter-row">
                                        <progress class="meter" value="{{ $role->menus_count }}" max="{{ max($total, 1) }}"
                                                  aria-label="Akses {{ $role->menus_count }} dari {{ $total }} menu"></progress>
                                        <span class="meter-label">{{ $role->menus_count }} dari {{ $total }} menu</span>
                                    </div>
                                @endif
                            </td>

                            <td class="text-center tabular-nums">{{ $role->users_count }}</td>

                            <td class="whitespace-nowrap text-slate-500">{{ $role->created_at?->translatedFormat('d M Y') }}</td>

                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                    <button type="button" class="btn btn-ghost btn-sm text-red-600 hover:bg-red-50 hover:text-red-700"
                                            data-role-delete
                                            data-url="{{ route('roles.destroy', $role) }}"
                                            data-name="{{ $role->name }}"
                                            @if ($role->is_super_admin)
                                                title="Role Super Admin tidak dapat dihapus"
                                            @elseif ($role->users_count > 0)
                                                title="Masih dipakai {{ $role->users_count }} user"
                                            @endif
                                            @disabled($role->is_super_admin || $role->users_count > 0)>
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Belum ada role. Klik <strong>Tambah Role</strong> untuk memulai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
            Role <strong>Super Admin</strong> selalu dapat membuka semua menu dan tidak dapat dihapus.
            Role yang masih dipakai user tidak dapat dihapus.
        </p>
    </div>
</x-layouts.app>