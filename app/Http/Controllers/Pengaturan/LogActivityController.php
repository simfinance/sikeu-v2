<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\LogActivity;
use App\Models\User;
use App\Support\ActivityCatalog;
use App\Support\ActivityDiff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Log Aktivitas (hanya baca): siapa menambah, mengubah, atau menghapus data, dan apa yang berubah.
 * GET halaman (index, show) terdaftar otomatis dari tabel menus. data ditulis manual di routes/web.php.
 */
class LogActivityController extends Controller
{
    private const PER_PAGE = 25;

    private const EVENTS = ['created', 'updated', 'deleted', 'restored'];

    private const RANGES = ['today', '7d', '30d', 'all', 'custom'];

    private const DEFAULT_RANGE = '7d';

    /** Batas panjang kata pencarian yang dianggap ID data (menghindari angka di luar jangkauan integer). */
    private const MAX_ID_LENGTH = 12;

    public function index(Request $request): View
    {
        $list = $this->listing($request);

        return view('pengaturan.log-activity.index', [
            'logs'     => $list['logs'],
            'filters'  => $list['filters'],
            'filtered' => $list['filtered'],
            'stats'    => $this->stats(),
            'types'    => $this->typeOptions(),
            'subtitle' => $this->subtitle($list['logs']->total(), $list['filtered']),
        ]);
    }

    /** Data daftar untuk pencarian, filter, dan paginasi tanpa muat ulang halaman (AJAX, GET). */
    public function data(Request $request): JsonResponse
    {
        $list = $this->listing($request);
        $logs = $list['logs'];

        return response()->json([
            'html'     => view('pengaturan.log-activity._list', ['logs' => $logs, 'filtered' => $list['filtered']])->render(),
            'subtitle' => $this->subtitle($logs->total(), $list['filtered']),
            'status'   => "{$logs->total()} aktivitas ditemukan.",
            'filtered' => $list['filtered'],
            'page'     => $logs->currentPage(),
            'stats'    => $this->stats(),
        ]);
    }

    public function show(Request $request, string $id): View
    {
        abort_unless(ctype_digit($id), 404);

        $log = LogActivity::query()->findOrFail($id);

        $history = LogActivity::query()
            ->where('subject_type', $log->subject_type)
            ->where('subject_id', $log->subject_id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $users = $this->usersFor($history->concat([$log]));
        $titles = ActivityCatalog::titles(collect([$log]));

        return view('pengaturan.log-activity.show', [
            'log'       => $log,
            'causer'    => $log->user_id ? $users->get($log->user_id) : null,
            'meta'      => ActivityCatalog::event($log->event),
            'typeLabel' => ActivityCatalog::typeLabel($log->subject_type),
            'typeIcon'  => ActivityCatalog::typeIcon($log->subject_type),
            'title'     => $titles[$log->subject_type.':'.$log->subject_id] ?? null,
            'rows'      => ActivityDiff::rows($log),
            'history'   => $history->map(fn (LogActivity $item): array => [
                'log'     => $item,
                'causer'  => $item->user_id ? $users->get($item->user_id) : null,
                'meta'    => ActivityCatalog::event($item->event),
                'summary' => ActivityCatalog::summary($item),
                'current' => $item->is($log),
            ]),
        ]);
    }

    /**
     * @return array{logs: \Illuminate\Pagination\LengthAwarePaginator, filters: array<string, string>, filtered: bool}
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
        $logs->withPath(route('log-activity.index'))->withQueryString();

        // Pelaku dan judul data dibaca sekaligus per halaman, bukan per baris
        $collection = $logs->getCollection();
        $users = $this->usersFor($collection);
        $titles = ActivityCatalog::titles($collection);

        $logs->through(fn (LogActivity $log): array => [
            'log'     => $log,
            'causer'  => $log->user_id ? $users->get($log->user_id) : null,
            'meta'    => ActivityCatalog::event($log->event),
            'type'    => ActivityCatalog::typeLabel($log->subject_type),
            'icon'    => ActivityCatalog::typeIcon($log->subject_type),
            'title'   => $titles[$log->subject_type.':'.$log->subject_id] ?? null,
            'summary' => ActivityCatalog::summary($log),
        ]);

        return [
            'logs'     => $logs,
            'filters'  => $filters,
            'filtered' => $filters['q'] !== ''
                || $filters['event'] !== ''
                || $filters['type'] !== ''
                || $filters['range'] !== self::DEFAULT_RANGE,
        ];
    }

    /** @return array<string, string> */
    private function filters(Request $request): array
    {
        $text = static fn (mixed $value, int $max): string => is_string($value) ? Str::limit(trim($value), $max, '') : '';

        $event = $request->query('event');
        $range = $request->query('range');

        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'q'     => $text($request->query('q'), 100),
            'event' => in_array($event, self::EVENTS, true) ? $event : '',
            'type'  => $text($request->query('type'), 150),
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
        $query = LogActivity::query();

        if ($filters['event'] !== '') {
            $query->where('event', $filters['event']);
        }

        if ($filters['type'] !== '') {
            $query->where('subject_type', $filters['type']);
        }

        [$start, $end] = $this->period($filters);

        if ($start !== null) {
            $query->where('created_at', '>=', $start);
        }

        if ($end !== null) {
            $query->where('created_at', '<=', $end);
        }

        if ($filters['q'] !== '') {
            $this->applySearch($query, $filters['q']);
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
     * Pencarian: nama atau username pelaku, alamat IP, ID data (jika berupa angka),
     * atau nama data pada modul yang terdaftar di ActivityCatalog.
     */
    private function applySearch(Builder $query, string $search): void
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $matches = ActivityCatalog::subjectMatches($search);

        $query->where(function (Builder $where) use ($like, $search, $matches): void {
            $where->where('ip_address', 'like', $like)
                ->orWhereIn('user_id', User::withTrashed()
                    ->where(fn (Builder $user) => $user->where('name', 'like', $like)->orWhere('username', 'like', $like))
                    ->select('id'));

            if (ctype_digit($search) && strlen($search) <= self::MAX_ID_LENGTH) {
                $where->orWhere('subject_id', (int) $search);
            }

            foreach ($matches as $type => $ids) {
                $where->orWhere(fn (Builder $subject) => $subject->where('subject_type', $type)->whereIn('subject_id', $ids));
            }
        });
    }

    /**
     * Pelaku untuk sekumpulan aktivitas, dibaca sekaligus. User yang dihapus lunak tetap ikut.
     *
     * @param  Collection<int, LogActivity>  $logs
     * @return Collection<int, User>
     */
    private function usersFor(Collection $logs): Collection
    {
        $ids = $logs->pluck('user_id')->filter()->unique()->values()->all();

        return $ids === []
            ? collect()
            : User::withTrashed()->whereIn('id', $ids)->get(['id', 'name', 'username'])->keyBy('id');
    }

    /** Modul yang pernah tercatat, untuk pilihan filter. @return array<string, string> */
    private function typeOptions(): array
    {
        return LogActivity::query()
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type')
            ->mapWithKeys(fn (string $type): array => [$type => ActivityCatalog::typeLabel($type)])
            ->all();
    }

    /** Hitungan hari ini untuk kartu ringkasan, tidak terpengaruh filter. @return array<string, int> */
    private function stats(): array
    {
        $counts = LogActivity::query()
            ->where('created_at', '>=', today())
            ->selectRaw('event, COUNT(*) AS total')
            ->groupBy('event')
            ->pluck('total', 'event');

        return [
            'total'   => (int) $counts->sum(),
            'created' => (int) ($counts['created'] ?? 0),
            'updated' => (int) ($counts['updated'] ?? 0),
            'deleted' => (int) ($counts['deleted'] ?? 0),
        ];
    }

    private function subtitle(int $total, bool $filtered): string
    {
        return $filtered
            ? "Ditemukan {$total} aktivitas sesuai filter."
            : "{$total} aktivitas dalam 7 hari terakhir.";
    }
}