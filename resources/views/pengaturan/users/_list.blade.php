<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Pengguna</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Login terakhir</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $row)
                @php($u = $row['user'])
                <tr @class(['row-inactive' => ! $u->is_active]) data-user-id="{{ $u->id }}">
                    <td>
                        <div class="user-cell">
                            <span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <p class="user-cell-name">
                                    {{ $u->name }}
                                    @if ($row['isSelf'])
                                        <span class="badge badge-brand">Anda</span>
                                    @endif
                                </p>
                                <p class="user-cell-sub">{{ $u->username }}</p>
                            </div>
                        </div>
                    </td>

                    <td class="text-slate-600">{{ $u->email }}</td>

                    <td>
                        <span @class(['badge', 'badge-brand' => $u->role?->is_super_admin, 'badge-gray' => ! $u->role?->is_super_admin])>
                            {{ $u->role?->name ?? '—' }}
                        </span>
                    </td>

                    <td>
                        <span data-status-badge
                              @class(['badge', 'badge-green' => $u->is_active, 'badge-gray' => ! $u->is_active])>
                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        @if ($row['isLoginLocked'])
                            <span class="badge badge-red" title="Diblokir setelah 3 kali salah memasukkan password">Login diblokir</span>
                        @endif
                    </td>

                    <td class="whitespace-nowrap text-slate-500">
                        @if ($u->last_login_at)
                            <span title="{{ $u->last_login_at->translatedFormat('d M Y H:i') }}">{{ $u->last_login_at->diffForHumans() }}</span>
                        @else
                            <span class="text-slate-400">Belum pernah</span>
                        @endif
                    </td>

                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            @if (auth()->user()->isSuperAdmin() && $row['isLoginLocked'])
                                <button type="button" class="btn btn-secondary btn-sm"
                                        data-login-unlock
                                        data-url="{{ route('users.login-lock.release', $u) }}"
                                        data-name="{{ $u->name }}">
                                    Rilis Blokir
                                </button>
                            @endif

                            @if ($row['canManage'])
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-secondary btn-sm">Ubah</a>
                            @else
                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                        title="Hanya Super Admin yang dapat mengelola akun Super Admin.">Ubah</button>
                            @endif

                            <button type="button" class="btn btn-ghost btn-sm"
                                    data-user-toggle
                                    data-url="{{ route('users.toggle', $u) }}"
                                    data-name="{{ $u->name }}"
                                    data-active="{{ $u->is_active ? '1' : '0' }}"
                                    @if ($row['lock']) title="{{ $row['lock'] }}" @endif
                                    @disabled($row['lock'] !== null)>
                                <span data-toggle-label>{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                            </button>

                            <button type="button" class="btn btn-ghost btn-sm text-red-600 hover:bg-red-50 hover:text-red-700"
                                    data-user-delete
                                    data-url="{{ route('users.destroy', $u) }}"
                                    data-name="{{ $u->name }}"
                                    @if ($row['lock']) title="{{ $row['lock'] }}" @endif
                                    @disabled($row['lock'] !== null)>
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">
                        @if ($filtered)
                            Tidak ada user yang cocok dengan filter.
                            <button type="button" class="font-medium text-brand-600 hover:underline" data-filter-reset>Reset filter</button>
                        @else
                            Belum ada user. Klik <strong>Tambah User</strong> untuk memulai.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $users->links('pagination.sakti') }}