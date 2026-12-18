<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\LogError;
use App\Services\LogFileSearch;
use App\Support\ErrorAdvisor;
use App\Support\TraceParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Log Error untuk programmer.
 * GET halaman (index, show) terdaftar otomatis dari tabel menus.
 * data dan status ditulis manual di routes/web.php.
 */
class LogErrorController extends Controller
{
    private const PER_PAGE = 20;

    private const STATUSES = ['open', 'recurring', 'resolved', 'all'];

    private const RANGES = ['1d', '7d', '30d'];

    private const SORTS = ['recent', 'frequent', 'newest'];

    public function index(Request $request): View
    {
        $list = $this->listing($request);

        return view('pengaturan.log-error.index', [
            'logs'        => $list['logs'],
            'filters'     => $list['filters'],
            'filtered'    => $list['filtered'],
            'fileEntries' => $list['fileEntries'],
            'codeSearch'  => $list['codeSearch'],
            'stats'       => $this->stats(),
            'subtitle'    => $this->subtitle($list['logs']->total(), $list['filtered']),
        ]);
    }

    /** Data daftar untuk pencarian, filter, dan paginasi tanpa muat ulang halaman (AJAX, GET). */
    public function data(Request $request): JsonResponse
    {
        $list = $this->listing($request);
        $logs = $list['logs'];

        return response()->json([
            'html'     => view('pengaturan.log-error._list', [
                'logs'        => $logs,
                'filtered'    => $list['filtered'],
                'fileEntries' => $list['fileEntries'],
                'codeSearch'  => $list['codeSearch'],
            ])->render(),
            'subtitle' => $this->subtitle($logs->total(), $list['filtered']),
            'status'   => "{$logs->total()} error ditemukan.",
            'filtered' => $list['filtered'],
            'page'     => $logs->currentPage(),
            'stats'    => $this->stats(),
        ]);
    }

    public function show(LogError $logError): View
    {
        $logError->loadMissing(['user', 'resolver']);

        $frames = TraceParser::parse((string) $logError->trace);
        $origin = TraceParser::origin((string) $logError->file, (int) $logError->line, $frames);

        $related = LogError::query()
            ->where('file', $logError->file)
            ->whereKeyNot($logError->getKey())
            ->orderByDesc('last_seen_at')
            ->limit(5)
            ->get(['id', 'fingerprint', 'exception_class', 'message', 'line', 'occurrences', 'status', 'last_seen_at']);

        return view('pengaturan.log-error.show', [
            'log'        => $logError,
            'origin'     => $origin,
            'groups'     => TraceParser::group($frames),
            'frameCount' => count($frames),
            'truncated'  => str_ends_with((string) $logError->trace, '...'),
            'advice'     => ErrorAdvisor::for($logError, $origin),
            'related'    => $related,
            'summary'    => $this->summary($logError, $origin),
        ]);
    }

    /** Ubah status dan atau catatan (AJAX). Mengirim flash agar pesan tampil setelah halaman dimuat ulang. */
    public function status(Request $request, LogError $logError): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in([LogError::STATUS_OPEN, LogError::STATUS_RESOLVED])],
            'note'   => ['nullable', 'string', 'max:1000'],
        ], [], ['status' => 'status', 'note' => 'catatan']);

        $changes = [];
        $message = null;

        if ($request->has('note')) {
            $note = filled($data['note'] ?? null) ? trim((string) $data['note']) : null;

            if ($note !== $logError->note) {
                $changes['note'] = $note;
                $message = "Catatan error {$logError->code} disimpan.";
            }
        }

        $target = $data['status'] ?? null;

        if ($target !== null && $target !== $logError->status) {
            if ($target === LogError::STATUS_RESOLVED) {
                $changes += [
                    'status'      => LogError::STATUS_RESOLVED,
                    'resolved_at' => now(),
                    'resolved_by' => $request->user()->getKey(),
                ];
                $message = "Error {$logError->code} ditandai selesai. Jika muncul lagi, statusnya otomatis terbuka kembali dan ditandai Kambuh.";
            } else {
                $changes += [
                    'status'      => LogError::STATUS_OPEN,
                    'resolved_at' => null,
                    'resolved_by' => null,
                ];
                $message = "Error {$logError->code} dibuka kembali.";
            }
        }

        if ($changes === []) {
            return response()->json(['message' => 'Tidak ada perubahan untuk disimpan.'], 422);
        }

        $logError->update($changes);

        session()->flash('success', $message);

        return response()->json(['message' => $message, 'status' => $logError->status]);
    }

    /**
     * @return array{logs: LengthAwarePaginator, filters: array<string, string>, filtered: bool, fileEntries: array<int, array<string, mixed>>, codeSearch: bool}
     */
    private function listing(Request $request): array
    {
        $q = $request->query('q');
        $search = is_string($q) ? Str::limit(trim($q), 150, '') : '';

        $status = in_array($request->query('status'), self::STATUSES, true) ? (string) $request->query('status') : 'open';
        $range = in_array($request->query('range'), self::RANGES, true) ? (string) $request->query('range') : '';
        $sort = in_array($request->query('sort'), self::SORTS, true) ? (string) $request->query('sort') : 'recent';

        $logs = $this->baseQuery($search, $status, $range, $sort)->paginate(self::PER_PAGE);

        // Halaman yang diminta melebihi jumlah halaman: mundur ke halaman terakhir
        if ($logs->isEmpty() && $logs->currentPage() > 1) {
            $logs = $this->baseQuery($search, $status, $range, $sort)
                ->paginate(self::PER_PAGE, ['*'], 'page', $logs->lastPage());
        }

        // Tautan halaman selalu menuju halaman daftar (bukan endpoint data); JavaScript mengambil nomor halamannya
        $logs->withPath(route('log-error.index'))->withQueryString();

        // Kode delapan karakter yang tidak ada di tabel: kemungkinan error database, yang hanya ada di file log
        $codeSearch = preg_match('/^[0-9a-f]{8}$/i', $search) === 1;
        $fileEntries = $codeSearch && $logs->total() === 0
            ? app(LogFileSearch::class)->find($search)
            : [];

        return [
            'logs'        => $logs,
            'filters'     => ['q' => $search, 'status' => $status, 'range' => $range, 'sort' => $sort],
            'filtered'    => $search !== '' || $status !== 'open' || $range !== '' || $sort !== 'recent',
            'fileEntries' => $fileEntries,
            'codeSearch'  => $codeSearch,
        ];
    }

    private function baseQuery(string $search, string $status, string $range, string $sort): Builder
    {
        // trace dan payload besar, jadi tidak dimuat untuk daftar
        $query = LogError::query()->select([
            'id', 'fingerprint', 'message', 'exception_class', 'file', 'line', 'method', 'url',
            'occurrences', 'status', 'first_seen_at', 'last_seen_at', 'resolved_at',
        ]);

        if ($status === 'open') {
            $query->where('status', LogError::STATUS_OPEN);
        } elseif ($status === 'recurring') {
            $query->where('status', LogError::STATUS_OPEN)->whereNotNull('resolved_at');
        } elseif ($status === 'resolved') {
            $query->where('status', LogError::STATUS_RESOLVED);
        }

        $since = match ($range) {
            '1d'    => now()->subDay(),
            '7d'    => now()->subDays(7),
            '30d'   => now()->subDays(30),
            default => null,
        };

        if ($since !== null) {
            $query->where('last_seen_at', '>=', $since);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '\\%_').'%';
            $isHex = preg_match('/^[0-9a-f]{4,64}$/i', $search) === 1;

            $query->where(function (Builder $where) use ($like, $isHex, $search): void {
                $where->where('message', 'like', $like)
                    ->orWhere('exception_class', 'like', $like)
                    ->orWhere('file', 'like', $like)
                    ->orWhere('url', 'like', $like);

                // Kode error = awal fingerprint
                if ($isHex) {
                    $where->orWhere('fingerprint', 'like', Str::lower($search).'%');
                }
            });
        }

        return match ($sort) {
            'frequent' => $query->orderByDesc('occurrences')->orderByDesc('last_seen_at')->orderByDesc('id'),
            'newest'   => $query->orderByDesc('first_seen_at')->orderByDesc('id'),
            default    => $query->orderByDesc('last_seen_at')->orderByDesc('id'),
        };
    }

    /** Hitungan untuk kartu ringkasan, tidak terpengaruh filter. */
    private function stats(): array
    {
        $row = DB::table('log_error')->selectRaw(
            "COALESCE(SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END), 0) AS open_count,
             COALESCE(SUM(CASE WHEN status = 'open' AND resolved_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS recurring_count,
             COALESCE(SUM(CASE WHEN status = 'open' AND last_seen_at >= ? THEN 1 ELSE 0 END), 0) AS recent_count,
             COALESCE(SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END), 0) AS resolved_count",
            [now()->subDay()->toDateTimeString()],
        )->first();

        return [
            'open'      => (int) ($row->open_count ?? 0),
            'recurring' => (int) ($row->recurring_count ?? 0),
            'recent'    => (int) ($row->recent_count ?? 0),
            'resolved'  => (int) ($row->resolved_count ?? 0),
        ];
    }

    private function subtitle(int $total, bool $filtered): string
    {
        return $filtered
            ? "Ditemukan {$total} error sesuai filter."
            : "{$total} error terbuka, diurutkan dari yang terakhir terjadi.";
    }

    /**
     * Ringkasan teks untuk disalin ke laporan atau chat tim. Tanpa payload agar data input tidak ikut tersebar.
     *
     * @param  array{file: string, line: int, from: string}|null  $origin
     */
    private function summary(LogError $log, ?array $origin): string
    {
        $message = Str::limit((string) preg_replace('/\s+/', ' ', (string) $log->message), 600);

        $lines = [
            "[ERROR {$log->code}] {$log->exception_class}",
            "Pesan     : {$message}",
            "Lokasi    : {$log->file}:{$log->line}",
        ];

        if ($origin !== null && $origin['from'] === 'trace') {
            $lines[] = "Titik awal: {$origin['file']}:{$origin['line']}";
        }

        $lines[] = "Request   : {$log->method} {$log->url}";
        $lines[] = sprintf(
            'Terjadi   : %dx (pertama %s, terakhir %s)',
            $log->occurrences,
            $log->first_seen_at?->format('d-m-Y H:i:s') ?? '-',
            $log->last_seen_at?->format('d-m-Y H:i:s') ?? '-',
        );
        $lines[] = 'Aplikasi  : '.config('app.name').' ('.config('app.env').')';

        return implode("\n", $lines);
    }
}