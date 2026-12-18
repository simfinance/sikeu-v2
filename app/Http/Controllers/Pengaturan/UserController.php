<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\EsaUserDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Management User.
 * GET halaman (index, create, edit) terdaftar otomatis dari tabel menus.
 * data, store, update, destroy, dan toggle ditulis manual di routes/web.php.
 */
class UserController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $list = $this->listing($request);

        return view('pengaturan.users.index', [
            'users'    => $list['users'],
            'roles'    => Role::query()->orderByDesc('is_super_admin')->orderBy('name')->get(['id', 'name']),
            'filters'  => $list['filters'],
            'filtered' => $list['filtered'],
            'subtitle' => $this->subtitle($list['users']->total(), $list['filtered']),
        ]);
    }

    /** Data daftar untuk pencarian dan paginasi tanpa muat ulang halaman (AJAX, GET). */
    public function data(Request $request): JsonResponse
    {
        $list = $this->listing($request);
        $users = $list['users'];

        return response()->json([
            'html'     => view('pengaturan.users._list', ['users' => $users, 'filtered' => $list['filtered']])->render(),
            'subtitle' => $this->subtitle($users->total(), $list['filtered']),
            'status'   => "{$users->total()} user ditemukan.",
            'filtered' => $list['filtered'],
            'page'     => $users->currentPage(),
        ]);
    }

    public function esaSearch(Request $request, EsaUserDirectory $directory): JsonResponse
    {
        $term = $request->query('q');

        return response()->json([
            'results' => $directory->search(is_string($term) ? $term : ''),
        ]);
    }

    public function create(): View
    {
        return view('pengaturan.users.form', $this->formData(null));
    }

    public function edit(User $user): View
    {
        abort_if($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403);

        return view('pengaturan.users.form', $this->formData($user));
    }

    public function store(UserRequest $request, EsaUserDirectory $directory): RedirectResponse
    {
        $source = $directory->find($request->integer('esa_user_id'));
        $directory->assertAvailable($source);

        $user = User::create(array_merge($request->userData(), [
            'esa_user_id' => $source->id,
            'name' => $source->nama,
            'username' => $source->user,
            'email' => $source->email,
            'password' => Str::random(64),
        ]));

        // Simpan hash ESA apa adanya, tanpa melewati cast hashed milik model.
        DB::table('users')->where('id', $user->getKey())->update([
            'password' => $source->password,
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "User \"{$user->name}\" berhasil ditambahkan.");
    }

    public function update(UserRequest $request, User $user, EsaUserDirectory $directory): RedirectResponse
    {
        $data = $request->userData();
        $deactivating = $user->is_active && array_key_exists('is_active', $data) && ! $data['is_active'];

        if (! $user->esa_user_id)
        {
            $source = $directory->find($request->integer('esa_user_id'));
            $directory->assertAvailable($source, $user->getKey());

            $data = array_merge($data, [
                'esa_user_id' => $source->id,
                'name' => $source->nama,
                'username' => $source->user,
                'email' => $source->email,
                'password' => Str::random(64),
            ]);

            $user->fill($data)->save();

            // Salin hash ESA apa adanya, tanpa re-hash.
            DB::table('users')->where('id', $user->getKey())->update([
                'password' => $source->password,
            ]);
        }
        else
        {
            $user->fill($data)->save();
        }

        if ($deactivating)
        {
            $this->endSessions($user);
        }

        return redirect()
            ->route('users.index')
            ->with('success', "User \"{$user->name}\" berhasil diperbarui.");
    }

    /** Rilis blokir login setelah diverifikasi oleh Super Admin (AJAX). */
    public function releaseLoginLock(User $user): JsonResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        if ($user->login_locked_at === null)
        {
            return response()->json([
                'message' => sprintf('Akun "%s" tidak sedang diblokir.', $user->name),
            ], 422);
        }

        $user->forceFill([
            'login_failed_attempts' => 0,
            'login_locked_at' => null,
            'login_unlocked_at' => now(),
            'login_unlocked_by' => auth()->id(),
        ])->save();

        return response()->json([
            'message' => sprintf('Blokir login untuk "%s" berhasil dirilis. User dapat mencoba login kembali.', $user->name),
        ]);
    }

    /** Aktif atau nonaktif (AJAX). */
    public function toggle(User $user): JsonResponse
    {
        if ($blocked = $this->guard($user)) {
            return $blocked;
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $this->endSessions($user);
        }

        return response()->json([
            'is_active' => $user->is_active,
            'message'   => $user->is_active
                ? "User \"{$user->name}\" diaktifkan."
                : "User \"{$user->name}\" dinonaktifkan. Sesi login yang sedang berjalan diakhiri.",
        ]);
    }

    /** Hapus lunak (AJAX). Username dan email user terhapus tetap terkunci. */
    public function destroy(User $user): JsonResponse
    {
        if ($blocked = $this->guard($user)) {
            return $blocked;
        }

        $user->delete();
        $this->endSessions($user);

        return response()->json(['message' => "User \"{$user->name}\" dihapus."]);
    }

    /**
     * Data daftar yang dipakai index (render awal) dan data (AJAX): filter, paginasi, dan status izin tiap baris.
     * Jika halaman yang diminta melebihi jumlah halaman (misalnya setelah menghapus baris terakhir),
     * hasilnya mundur ke halaman terakhir.
     *
     * @return array{users: LengthAwarePaginator, filters: array<string, mixed>, filtered: bool}
     */
    private function listing(Request $request): array
    {
        $actor = $request->user();

        $q = $request->query('q');
        $search = is_string($q) ? Str::limit(trim($q), 100, '') : '';
        $roleId = max(0, $request->integer('role'));
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '';

        $users = $this->baseQuery($search, $roleId, $status)->paginate(self::PER_PAGE);

        if ($users->isEmpty() && $users->currentPage() > 1) {
            $users = $this->baseQuery($search, $roleId, $status)
                ->paginate(self::PER_PAGE, ['*'], 'page', $users->lastPage());
        }

        // Tautan halaman selalu menuju halaman daftar (bukan endpoint data); JavaScript mengambil nomor halamannya
        $users->withPath(route('users.index'))->withQueryString();

        $actorIsSuper = $actor->isSuperAdmin();
        $activeSupers = User::query()->activeSuperAdmin()->count();

        $users->through(fn (User $user): array => [
            'user'      => $user,
            'isSelf'    => $user->is($actor),
            'isLoginLocked' => $user->login_locked_at !== null,
            'canManage' => ! $user->isSuperAdmin() || $actorIsSuper,
            'lock'      => $this->restriction($user, $actor, $activeSupers),
        ]);

        return [
            'users'    => $users,
            'filters'  => ['q' => $search, 'role' => $roleId, 'status' => $status],
            'filtered' => $search !== '' || $roleId > 0 || $status !== '',
        ];
    }

    private function baseQuery(string $search, int $roleId, string $status): Builder
    {
        $query = User::query()->with('role');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '\\%_').'%';

            $query->where(fn (Builder $where) => $where
                ->where('name', 'like', $like)
                ->orWhere('username', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        if ($roleId > 0) {
            $query->where('role_id', $roleId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->orderBy('name')->orderBy('id');
    }

    private function subtitle(int $total, bool $filtered): string
    {
        return $filtered
            ? "Ditemukan {$total} user sesuai filter."
            : "Kelola akun pengguna dan perannya. Total {$total} user.";
    }

    /**
     * Cek yang dipakai toggle dan destroy: hak mengelola Super Admin, akun sendiri, Super Admin terakhir.
     */
    private function guard(User $user): ?JsonResponse
    {
        $actor = auth()->user();

        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengelola akun Super Admin.'], 403);
        }

        $reason = $this->restriction($user, $actor, User::query()->activeSuperAdmin()->count());

        return $reason !== null ? response()->json(['message' => $reason], 422) : null;
    }

    /** Alasan sebuah akun tidak boleh dinonaktifkan atau dihapus oleh $actor. Null jika boleh. */
    private function restriction(User $user, User $actor, int $activeSupers): ?string
    {
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return 'Hanya Super Admin yang dapat mengelola akun Super Admin.';
        }

        if ($user->is($actor)) {
            return 'Anda tidak dapat melakukan ini pada akun Anda sendiri.';
        }

        if ($user->is_active && $user->isSuperAdmin() && $activeSupers <= 1) {
            return 'Ini satu-satunya Super Admin aktif.';
        }

        return null;
    }

    /**
     * Akhiri sesi login sebuah user (hanya untuk SESSION_DRIVER=database). Untuk driver lain,
     * middleware EnsureUserIsActive mengeluarkan user nonaktif pada request berikutnya.
     * Jika yang diubah akun sendiri, sesi yang sedang dipakai dipertahankan.
     */
    private function endSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        try {
            $query = DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey());

            if ($user->is(auth()->user())) {
                $query->where('id', '!=', session()->getId());
            }

            $query->delete();
        } catch (Throwable $e) {
            Log::warning("Gagal mengakhiri sesi user #{$user->getKey()}: ".$e->getMessage());
        }
    }

    /** @return array<string, mixed> */
    private function formData(?User $user): array
    {
        $actor = auth()->user();

        $roles = Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query->where('is_super_admin', false))
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get(['id', 'name', 'is_super_admin']);

        return [
            'user'   => $user,
            'roles'  => $roles,
            'isSelf' => $user !== null && $user->is($actor),
        ];
    }
}