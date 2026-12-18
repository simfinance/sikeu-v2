<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\LogAuth;
use App\Models\User;
use App\Services\LoginThreatDetector;
use App\Support\AuthLogCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Log Auth (hanya baca): riwayat login, login gagal, terkunci, dan logout.
 * GET halaman (index, show) terdaftar otomatis dari tabel menus. data ditulis manual di routes/web.php.
 */
class LogAuthController extends Controller
{
    private const PER_PAGE = 25;

    private const RANGES = ['today', '24h', '7d', '30d', 'all', 'custom'];

    private const DEFAULT_RANGE = '7d';

    public function __construct(private readonly LoginThreatDetector $threats)
    {
    }

    public function index(Request $request): View
    {
        $list = $this->listing($request);

        return view('pengaturan.log-auth.index', [
            'logs'     => $list['logs'],
            'filters'  => $list['filters'],
            'filtered' => $list['filtered'],
            'stats'    => $this->stats(),
            'alerts'   => $this->threats->summary(),
            'subtitle' => $this->subtitle($list['logs']->total(), $list['filtered']),
        ]);
    }

    /** Data daftar untuk pencarian, filter, dan paginasi tanpa muat ulang halaman (AJAX, GET). */
    public function data(Request $request): JsonResponse
    {
        $list = $this->listing($request);
        $logs = $list['logs'];

        return response()->json([
            'html'     => view('pengaturan.log-auth._list', ['logs' => $logs, 'filtered' => $list['filtered']])->render(),
            'alerts'   => view('pengaturan.log-auth._alerts', ['alerts' => $this->threats->summary()])->render(),
            'subtitle' => $this->subtitle($logs->total(), $list['filtered']),
            'status'   => "{$logs->total()} catatan ditemukan.",
            'filtered' => $list['filtered'],
            'page'     => $logs->currentPage(),
            'stats'    => $this->stats(),
        ]);
    }

    public function show(Request $request, string $id): View
    {
        abort_unless(ctype_digit($id), 404);

        $log = LogAuth::query()->findOrFail($id);

        $sameIp = $log->ip_address
            ? $this->related(LogAuth::query()->where('ip_address', $log->ip_address), $log)
            : collect();

        $sameUser = filled($log->username)
            ? $this->related(LogAuth::query()->where('username', $log->username), $log)
            : collect();

        $people = $this->people(collect([$log]));
        $user = $this->resolve($log, $people);
        $state = $this->state($user, $log->username);

        return view('pengaturan.log-auth.show', [
            'log'      => $log,
            'user'     => $user,
            'state'    => $state,
            'meta'     => AuthLogCatalog::event($log->event),
            'agent'    => AuthLogCatalog::agent($log->user_agent),
            'note'     => $this->explain($log, $state),
            'sameIp'   => $sameIp,
            'sameUser' => $sameUser,
        ]);
    }

    /**
     * @return array{logs: LengthAwarePaginator, filters: array<string, string>, filtered: bool}
     */
    private function listing(Request $request): array
    {
        $filters = $this->filters($request);

        $logs = $this->baseQuery($filters)->paginate(self::PER_PAGE);

        // Halaman yang diminta melebihi jumlah halaman: mundur ke halaman terakhir
        if ($logs->isEmpty() && $logs->currentPage() > 1) {
            $logs = $this->baseQuery($filters)->paginate(self::PER_PAGE, ['*'], 'page', $logs->lastPage());
        }

        // Tautan halaman selalu menuju halaman daftar (bukan endpoint data); JavaScript mengambil nomor halamannya
        $logs->withPath(route('log-auth.index'))->withQueryString();

        // Data user dibaca sekaligus per halaman, bukan per baris
        $people = $this->people($logs->getCollection());

        $logs->through(function (LogAuth $log) use ($people): array {
            $user = $this->resolve($log, $people);

            return [
                'log'   => $log,
                'user'  => $user,
                'state' => $this->state($user, $log->username),
                'meta'  => AuthLogCatalog::event($log->event),
                'agent' => AuthLogCatalog::agent($log->user_agent),
            ];
        });

        return [
            'logs'     => $logs,
            'filters'  => $filters,
            'filtered' => $filters['q'] !== ''
                || $filters['event'] !== ''
                || $filters['range'] !== self::DEFAULT_RANGE,
        ];
    }

    /** @return array<string, string> */
    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $event = $request->query('event');
        $range = $request->query('range');

        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'q'     => is_string($q) ? Str::limit(trim($q), 100, '') : '',
            'event' => in_array($event, AuthLogCatalog::EVENTS, true) ? $event : '',
            'range' => in_array($range, self::RANGES, true) ? $range : self::DEFAULT_RANGE,
            'from'  => $from,
            'to'    => $to,
        ];
    }

    /** Tanggal valid berformat Y-m-d, atau string kosong. */
    private function date(mixed $value): string
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1) {
            return '';
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : '';
    }

    /** @param  array<string, string>  $filters */
    private function baseQuery(array $filters): Builder
    {
        $query = LogAuth::query();

        if ($filters['event'] !== '') {
            $query->where('event', $filters['event']);
        }

        [$start, $end] = $this->period($filters);

        if ($start !== null) {
            $query->where('created_at', '>=', $start);
        }

        if ($end !== null) {
            $query->where('created_at', '<=', $end);
        }

        if ($filters['q'] !== '') {
            $like = '%'.addcslashes($filters['q'], '\\%_').'%';

            // Username yang dicatat, alamat IP, atau nama user (user yang dihapus lunak tetap ikut)
            $query->where(function (Builder $where) use ($like): void {
                $where->where('username', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhereIn('user_id', User::withTrashed()->where('name', 'like', $like)->select('id'));
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Rentang waktu. Isian tanggal hanya berlaku jika rentang "custom" dipilih.
     *
     * @param  array<string, string>  $filters
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function period(array $filters): array
    {
        return match ($filters['range']) {
            'today'  => [today(), null],
            '24h'    => [now()->subDay(), null],
            '7d'     => [now()->subDays(7), null],
            '30d'    => [now()->subDays(30), null],
            'custom' => [
                $filters['from'] !== '' ? Carbon::parse($filters['from'])->startOfDay() : null,
                $filters['to'] !== '' ? Carbon::parse($filters['to'])->endOfDay() : null,
            ],
            default  => [null, null],
        };
    }

    /**
     * User yang terkait dengan sekumpulan catatan, dibaca dengan satu query:
     * lewat user_id, atau lewat username (untuk login gagal yang tidak punya user_id).
     * User yang dihapus lunak tetap ikut.
     *
     * @param  Collection<int, LogAuth>  $logs
     * @return array{id: Collection<int, User>, name: Collection<string, User>}
     */
    private function people(Collection $logs): array
    {
        $ids = $logs->pluck('user_id')->filter()->unique()->values()->all();
        $names = $logs->pluck('username')->filter()->map(fn ($name): string => Str::lower((string) $name))->unique()->values()->all();

        if ($ids === [] && $names === []) {
            return ['id' => collect(), 'name' => collect()];
        }

        $users = User::withTrashed()
            ->where(function (Builder $where) use ($ids, $names): void {
                if ($ids !== []) {
                    $where->whereIn('id', $ids);
                }

                if ($names !== []) {
                    $where->orWhereIn('username', $names);
                }
            })
            ->get(['id', 'name', 'username', 'is_active', 'deleted_at']);

        return [
            'id'   => $users->keyBy('id'),
            'name' => $users->keyBy(fn (User $user): string => Str::lower($user->username)),
        ];
    }

    /** @param  array{id: Collection<int, User>, name: Collection<string, User>}  $people */
    private function resolve(LogAuth $log, array $people): ?User
    {
        if ($log->user_id !== null && $people['id']->has($log->user_id)) {
            return $people['id']->get($log->user_id);
        }

        return filled($log->username) ? $people['name']->get(Str::lower($log->username)) : null;
    }

    /** Keadaan akun saat ini: active, inactive, deleted, unknown (username tidak terdaftar), atau null (tanpa username). */
    private function state(?User $user, ?string $username): ?string
    {
        if ($user === null) {
            return filled($username) ? 'unknown' : null;
        }

        if ($user->trashed()) {
            return 'deleted';
        }

        return $user->is_active ? 'active' : 'inactive';
    }

    /** Penjelasan singkat sebuah kejadian, berdasarkan status akun saat ini. */
    private function explain(LogAuth $log, ?string $state): ?string
    {
        return match ($log->event) {
            'login_failed' => match ($state) {
                'unknown'  => 'Username ini tidak terdaftar sebagai user. Kemungkinan salah ketik, atau ada pihak yang menebak akun.',
                'inactive' => 'Akun ini terdaftar tetapi saat ini nonaktif, sehingga login ditolak walaupun passwordnya benar.',
                'deleted'  => 'Akun ini sudah dihapus, sehingga login ditolak.',
                default    => 'Akun ini terdaftar dan aktif, sehingga penyebab yang paling mungkin adalah password yang salah.',
            },
            'lockout'      => 'Batas percobaan login gagal untuk kombinasi username dan alamat IP ini tercapai, sehingga login diblokir sementara. Kejadian ini dicatat sekali per menit.',
            'login'        => 'Login berhasil. Waktu login terakhir pada akun user diperbarui.',
            'logout'       => 'User keluar dari aplikasi.',
            default        => null,
        };
    }

    /**
     * Kejadian lain yang terkait (IP atau username yang sama), terbaru lebih dulu.
     *
     * @return Collection<int, LogAuth>
     */
    private function related(Builder $query, LogAuth $log): Collection
    {
        return $query->whereKeyNot($log->getKey())->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get();
    }

    /** Hitungan hari ini untuk kartu ringkasan, tidak terpengaruh filter. @return array<string, int> */
    private function stats(): array
    {
        $counts = LogAuth::query()
            ->where('created_at', '>=', today())
            ->selectRaw('event, COUNT(*) AS total')
            ->groupBy('event')
            ->pluck('total', 'event');

        $users = LogAuth::query()
            ->where('event', 'login')
            ->where('created_at', '>=', today())
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        return [
            'login'   => (int) ($counts['login'] ?? 0),
            'failed'  => (int) ($counts['login_failed'] ?? 0),
            'lockout' => (int) ($counts['lockout'] ?? 0),
            'logout'  => (int) ($counts['logout'] ?? 0),
            'users'   => $users,
        ];
    }

    private function subtitle(int $total, bool $filtered): string
    {
        return $filtered
            ? "Ditemukan {$total} catatan sesuai filter."
            : "{$total} catatan dalam 7 hari terakhir.";
    }
}