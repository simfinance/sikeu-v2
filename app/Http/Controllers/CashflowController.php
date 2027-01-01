<?php

namespace App\Http\Controllers;

use App\Models\Cashin;
use App\Models\Cashout;
use App\Models\CashoutDetail;
use App\Models\Cashtemp;
use App\Models\Customer;
use App\Models\LogCashTransaction;
use App\Models\ReportCashtemp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CashflowController extends Controller
{
    public function index(Request $request): View
    {
        $start = $request->query('start', now()->startOfMonth()->toDateString());
        $end = $request->query('end', now()->toDateString());
        $isSuperAdmin = auth()->user()->isSuperAdmin();
        $selectedUnit = null;

        if ($isSuperAdmin) {
            $selectedUnit = $request->validate([
                'kode_unit' => ['nullable', 'string', 'max:100'],
            ])['kode_unit'] ?? null;
        }

        $kodeUnit = $this->cashflowUnitFilter($selectedUnit);
        $unitOptions = $isSuperAdmin ? $this->cashflowUnitOptions() : collect();

        $cashinRows = $this->cashinRows($start, $end, 'all', $kodeUnit);
        $cashoutRows = $this->cashoutRows($start, $end, 'all', $kodeUnit);
        $cashtempRows = $this->cashtempRows($start, $end, $kodeUnit);

        return view('cashflow.index', [
            'cashinRows' => $cashinRows,
            'cashoutRows' => $cashoutRows,
            'cashtempRows' => $cashtempRows,
            'cashoutDivisions' => $this->cashoutDivisionOptions(),
            'start' => $start,
            'end' => $end,
            'isSuperAdmin' => $isSuperAdmin,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $selectedUnit ?? '',
            'subtitle' => 'Transaksi masuk, transaksi keluar, kas sementara, dan pengajuan.',
        ]);
    }

    public function cashinData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
            'user' => ['nullable', 'string'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
        ]);

        $rows = $this->cashinRows(
            $validated['start'],
            $validated['end'],
            $validated['user'] ?? 'all',
            $this->cashflowUnitFilter($validated['kode_unit'] ?? null)
        );

        return response()->json([
            'html' => view('cashflow._cashin-rows', ['rows' => $rows])->render(),
            'subtitle' => 'Transaksi masuk, transaksi keluar, kas sementara, dan pengajuan.',
            'status' => count($rows).' data BKM',
            'filtered' => false,
            'page' => 1,
        ]);
    }

    private function cashinRows(string $start, string $end, string $user, ?string $kodeUnit = null): array
    {
        $rows = Cashin::query()
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->whereBetween('tanggal', [$start, $end])
            ->when($user !== 'all', function ($query) use ($user) {
                $query->where('created_by', $user);
            })
            ->orderBy('kode_transaksi')
            ->get();

        $cashiers = DB::connection('db_200')
            ->table('users_simpia')
            ->whereIn('id', $rows->pluck('created_by')->filter()->unique())
            ->pluck('nama', 'id');

        return $rows->map(function (Cashin $cashin) use ($cashiers): array {
            return [
                'id' => $cashin->id,
                'token' => $cashin->token,
                'kode_transaksi_plain' => $cashin->kode_transaksi,
                'tanggal' => $cashin->tanggal?->format('Y-m-d'),
                'tanggal_format' => $cashin->tanggal?->format('d/m/Y'),
                'kasir' => $cashiers->get($cashin->created_by, '-'),
                'customer' => $cashin->customer,
                'keterangan' => $cashin->keterangan,
                'nominal' => (float) $cashin->nominal,
                'nominal_format' => number_format((float) $cashin->nominal),
                'status' => (int) $cashin->status,
                'icon_status' => (int) $cashin->status === 1 ? 'locked' : 'open',
                'created_by' => (int) $cashin->created_by,
                'can_manage' => (int) $cashin->status !== 1,
            ];
        })->all();
    }


    public function cashoutData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
            'user' => ['nullable', 'string'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
        ]);

        $rows = $this->cashoutRows(
            $validated['start'],
            $validated['end'],
            $validated['user'] ?? 'all',
            $this->cashflowUnitFilter($validated['kode_unit'] ?? null)
        );

        return response()->json([
            'html' => view('cashflow._cashout-rows', ['rows' => $rows])->render(),
            'status' => count($rows).' data BKK',
        ]);
    }

    private function cashoutRows(string $start, string $end, string $user, ?string $kodeUnit = null): array
    {
        $rows = Cashout::query()
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->whereBetween('tanggal', [$start, $end])
            ->when($user !== 'all', function ($query) use ($user) {
                $query->where('created_by', $user);
            })
            ->orderBy('kode_transaksi')
            ->get();

        $cashiers = DB::connection('db_200')
            ->table('users_simpia')
            ->whereIn('id', $rows->pluck('created_by')->filter()->unique())
            ->pluck('nama', 'id');

        return $rows->map(function (Cashout $cashout) use ($cashiers): array
        {
            return [
                'id' => $cashout->id,
                'token' => $cashout->token,
                'kode_transaksi_plain' => $cashout->kode_transaksi,
                'tanggal' => $cashout->tanggal?->format('Y-m-d'),
                'tanggal_format' => $cashout->tanggal?->format('d/m/Y'),
                'kasir' => $cashiers->get($cashout->created_by, '-'),
                'customer' => $cashout->customer,
                'keterangan' => $cashout->keterangan,
                'nominal' => (float) $cashout->nominal,
                'nominal_format' => number_format((float) $cashout->nominal),
                'status' => (int) $cashout->status,
                'icon_status' => (int) $cashout->status === 1 ? 'locked' : 'open',
                'created_by' => (int) $cashout->created_by,
                'can_manage' => (int) $cashout->status !== 1,
            ];
        })->all();
    }

    public function cashoutDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $kodeUnit = $this->cashflowUnitFilter(null);

        $cashout = Cashout::query()
            ->where('id', $validated['id'])
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->firstOrFail();

        $deskripsi = $cashout->deskripsi ?? [];

        if (empty($deskripsi))
        {
            $details = CashoutDetail::query()
                ->where('cashout_id', $cashout->id)
                ->where('is_deleted', 0)
                ->orderBy('id')
                ->get();

            $deskripsi = $details->values()->map(function (CashoutDetail $detail, int $index): array
            {
                $number = $index + 1;

                return [
                    'no_bukti_'.$number => $detail->no_bukti,
                    'akun_'.$number => $detail->akun,
                    'deskripsi_'.$number => $detail->deskripsi,
                    'nominal_'.$number => (float) $detail->nominal,
                    'unit_'.$number => $detail->unit_kerja,
                ];
            })->all();
        }

        return response()->json([
            'id' => $cashout->id,
            'kode_transaksi' => $cashout->kode_transaksi,
            'tanggal' => $cashout->tanggal?->format('Y-m-d'),
            'customer' => $cashout->customer,
            'nominal' => (float) $cashout->nominal,
            'keterangan' => $cashout->keterangan,
            'deskripsi' => $deskripsi,
            'status' => (int) $cashout->status,
        ]);
    }

    public function cashoutSubmit(Request $request): JsonResponse
    {
        $rules = [
            'id' => ['required', 'string'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
            'no_invoice' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'customer' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ];

        for ($index = 1; $index <= 6; $index++)
        {
            $rules['no_bukti_'.$index] = ['nullable', 'string', 'max:100'];
            $rules['akun_'.$index] = ['nullable', 'string', 'max:100'];
            $rules['deskripsi_'.$index] = ['nullable', 'string'];
            $rules['nominal_'.$index] = ['nullable', 'numeric', 'min:0'];
            $rules['unit_'.$index] = ['nullable', 'integer', 'exists:db_200.unit_rab,id'];
        }

        $validated = $request->validate($rules);
        $sourceUser = $this->sourceUser();
        $kodeUnit = $this->cashflowUnitFilter(null);
        $createUnit = $validated['id'] === 'none'
            ? $this->cashflowCreateUnit($sourceUser, $validated['kode_unit'] ?? null)
            : null;
        $deskripsi = [];
        $nominal = 0;

        for ($index = 1; $index <= 6; $index++)
        {
            $amount = (float) $request->input('nominal_'.$index, 0);
            $unit = $request->input('unit_'.$index);

            $deskripsi[] = [
                'no_bukti_'.$index => $request->input('no_bukti_'.$index),
                'akun_'.$index => $request->input('akun_'.$index),
                'deskripsi_'.$index => $request->input('deskripsi_'.$index),
                'nominal_'.$index => $amount,
                'unit_'.$index => $unit !== null && $unit !== '' ? (int) $unit : null,
            ];

            $nominal += $amount;
        }

        try
        {
            $cashout = DB::connection('db_200')->transaction(function () use ($validated, $request, $sourceUser, $kodeUnit, $createUnit, $deskripsi, $nominal)
            {
                if ($validated['id'] === 'none')
                {
                    $tanggal = $validated['tanggal'];
                    $lastInvoice = Cashout::query()
                        ->where('kode_unit', $createUnit)
                        ->where('is_deleted', 0)
                        ->whereMonth('tanggal', date('m', strtotime($tanggal)))
                        ->whereYear('tanggal', date('Y', strtotime($tanggal)))
                        ->orderByDesc('kode_transaksi')
                        ->value('kode_transaksi');

                    $sequence = $lastInvoice
                        ? (int) substr((string) $lastInvoice, 1, 3) + 1
                        : 1;

                    $kodeTransaksi = 'k'.sprintf('%03d', $sequence).date('my', strtotime($tanggal));

                    $cashout = Cashout::query()->create([
                        'kode_transaksi' => $kodeTransaksi,
                        'token' => sha1($kodeTransaksi.now()->format('YmdHis')),
                        'tanggal' => $tanggal,
                        'customer' => $validated['customer'],
                        'nominal' => $nominal,
                        'keterangan' => $request->input('keterangan'),
                        'deskripsi' => $deskripsi,
                        'status' => 0,
                        'kode_unit' => $createUnit,
                        'created_by' => $sourceUser->id,
                    ]);
}
                else
                {
                    $cashout = Cashout::query()
                        ->where('id', $validated['id'])
                        ->where('is_deleted', 0)
                        ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                        {
                            $query->where('kode_unit', $kodeUnit);
                        })
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_if((int) $cashout->status === 1, 422, 'Transaksi sudah diproses dan tidak dapat diubah.');

                    $oldData = $cashout->toArray();

                    $cashout->fill([
                        'kode_transaksi' => $validated['no_invoice'] ?: $cashout->kode_transaksi,
                        'tanggal' => $validated['tanggal'],
                        'customer' => $validated['customer'],
                        'nominal' => $nominal,
                        'keterangan' => $request->input('keterangan'),
                        'deskripsi' => $deskripsi,
                        'status' => 0,
                        'updated_by' => $sourceUser->id,
                    ]);
                    $cashout->save();

                    CashoutDetail::query()
                        ->where('cashout_id', $cashout->id)
                        ->delete();

                    LogCashTransaction::query()->create([
                        'type' => 'cashout',
                        'id_transaksi' => $cashout->id,
                        'author' => $sourceUser->id,
                        'activity' => 'Mengubah Data Transaksi. Data Old: '.json_encode($oldData).' <=> Data Ubah: '.json_encode([
                            'kode_transaksi' => $cashout->kode_transaksi,
                            'nominal' => $cashout->nominal,
                            'keterangan' => $cashout->keterangan,
                            'deskripsi' => $cashout->deskripsi,
                        ]),
                    ]);
                }

                for ($index = 1; $index <= 6; $index++)
                {
                    $unit = $request->input('unit_'.$index);

                    if ($unit === null || $unit === '')
                    {
                        continue;
                    }

                    CashoutDetail::query()->create([
                        'cashout_id' => $cashout->id,
                        'unit_kerja' => (int) $unit,
                        'no_bukti' => $request->input('no_bukti_'.$index),
                        'akun' => $request->input('akun_'.$index),
                        'deskripsi' => $request->input('deskripsi_'.$index),
                        'nominal' => (float) $request->input('nominal_'.$index, 0),
                        'is_deleted' => 0,
                    ]);
                }

                return $cashout;
            });

            return response()->json([
                'id' => $cashout->id,
                'status' => 'success',
                'title' => 'BKK berhasil disimpan',
                'message' => 'Data transaksi keluar berhasil disimpan.',
                'kode_transaksi' => $cashout->kode_transaksi,
                'nominal' => (float) $cashout->nominal,
            ]);
}
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data BKK belum berhasil disimpan.',
                'hint' => 'Periksa kembali data transaksi dan pastikan unit transaksi sudah dipilih.',
            ], 422);
        }
    }

    public function cashoutDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit)
            {
                $cashout = Cashout::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if((int) $cashout->status === 1, 422, 'Transaksi sudah diproses ke akunting.');

                $invoice = $cashout->kode_transaksi;
                $laterRows = Cashout::query()
                    ->where('kode_unit', $cashout->kode_unit)
                    ->where('is_deleted', 0)
                    ->where('kode_transaksi', '>', $invoice)
                    ->whereMonth('tanggal', $cashout->tanggal->month)
                    ->whereYear('tanggal', $cashout->tanggal->year)
                    ->orderBy('kode_transaksi')
                    ->lockForUpdate()
                    ->get();

                foreach ($laterRows as $row)
                {
                    $sequence = max(0, (int) substr($row->kode_transaksi, 1, 3) - 1);
                    $row->kode_transaksi = 'k'.sprintf('%03d', $sequence).$cashout->tanggal->format('my');
                    $row->save();
                }

                $cashout->is_deleted = 1;
                $cashout->deleted_by = $actorId;
                $cashout->deleted_at = now();
                $cashout->kode_transaksi = 'DEL'.now()->format('YmdHis');
                $cashout->save();

                CashoutDetail::query()
                    ->where('cashout_id', $cashout->id)
                    ->update(['is_deleted' => 1]);

                LogCashTransaction::query()->create([
                    'type' => 'cashout',
                    'id_transaksi' => $cashout->id,
                    'author' => $actorId,
                    'activity' => 'Menghapus data transaksi',
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Data BKK berhasil dihapus.',
            ]);
}
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function autoSortBkk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_unit' => ['nullable', 'string', 'max:100'],
        ]);
        $kodeUnit = $this->cashflowUnitFilter($validated['kode_unit'] ?? null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($kodeUnit)
            {
                $rows = Cashout::query()
                    ->where('is_deleted', 0)
                    ->whereMonth('tanggal', now()->month)
                    ->whereYear('tanggal', now()->year)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->orderBy('kode_unit')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('kode_unit');

                foreach ($rows as $unitRows)
                {
                    foreach ($unitRows as $cashout)
                    {
                        $cashout->kode_transaksi = '000000000';
                        $cashout->save();
                    }

                    foreach ($unitRows->values() as $index => $cashout)
                    {
                        $cashout->kode_transaksi = 'k'.sprintf('%03d', $index + 1).now()->format('my');
                        $cashout->save();
                    }
                }
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Nomor BKK berhasil diurutkan kembali.',
            ]);
}
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Nomor BKK belum dapat diurutkan. Silakan coba kembali.',
            ], 422);
        }
    }

    public function cashoutPrint(string $token): View
    {
        $cashout = Cashout::query()
            ->where('token', $token)
            ->where('is_deleted', 0)
            ->firstOrFail();

        if (empty($cashout->deskripsi))
        {
            $details = CashoutDetail::query()
                ->where('cashout_id', $cashout->id)
                ->where('is_deleted', 0)
                ->orderBy('id')
                ->get();

            $cashout->deskripsi = $details->values()->map(function (CashoutDetail $detail, int $index): array
            {
                $number = $index + 1;

                return [
                    'no_bukti_'.$number => $detail->no_bukti,
                    'akun_'.$number => $detail->akun,
                    'deskripsi_'.$number => $detail->deskripsi,
                    'nominal_'.$number => (float) $detail->nominal,
                    'unit_'.$number => $detail->unit_kerja,
                ];
            })->all();
        }

        $cashier = DB::connection('db_200')
            ->table('users_simpia')
            ->where('id', $cashout->created_by)
            ->value('nama');

        return view('cashflow.print-cashout', [
            'data' => $cashout,
            'cashier' => $cashier ?? '-',
            'terbilang' => $this->terbilang((int) $cashout->nominal).' rupiah',
            'tanggalCetak' => $this->formatTanggalIndonesia($cashout->tanggal),
        ]);
    }

    private function cashoutDivisionOptions(): array
    {
        $divisions = DB::connection('db_200')
            ->table('unit_rab')
            ->whereNull('parent_id')
            ->orderBy('kode_bidang')
            ->get();

        $options = [];

        foreach ($divisions as $division)
        {
            $options[] = [
                'id' => $division->id,
                'label' => trim($division->kode_bidang.'. '.$division->nama_bidang),
            ];

            $subdivisions = DB::connection('db_200')
                ->table('unit_rab')
                ->where('parent_id', $division->id)
                ->orderBy('kode_bidang')
                ->get();

            foreach ($subdivisions as $subdivision)
            {
                $options[] = [
                    'id' => $subdivision->id,
                    'label' => '— '.$subdivision->kode_bidang.'. '.$subdivision->nama_bidang,
                ];
            }
        }

        return $options;
    }

    public function cashtempData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
        ]);

        $rows = $this->cashtempRows(
            $validated['start'],
            $validated['end'],
            $this->cashflowUnitFilter($validated['kode_unit'] ?? null)
        );

        return response()->json([
            'html' => view('cashflow._cashtemp-rows', ['rows' => $rows])->render(),
            'status' => count($rows).' data Kas Sementara',
        ]);
    }

    private function cashtempRows(string $start, string $end, ?string $kodeUnit = null): array
    {
        $rows = Cashtemp::query()
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('kode_transaksi')
            ->get();

        $cashiers = DB::connection('db_200')
            ->table('users_simpia')
            ->whereIn('id', $rows->pluck('created_by')->filter()->unique())
            ->pluck('nama', 'id');

        $employeeCodes = $rows
            ->where('jenis_cust', 'usk')
            ->pluck('customer')
            ->filter()
            ->unique();

        $studentCodes = $rows
            ->where('jenis_cust', 'santri')
            ->pluck('customer')
            ->filter()
            ->unique();

        $employees = DB::connection('db_200')
            ->table('data_karyawan')
            ->whereIn('no_pegawai', $employeeCodes)
            ->pluck('nama_pegawai', 'no_pegawai');

        $students = DB::connection('db_200')
            ->table('data_santri')
            ->whereIn('kode_siswa', $studentCodes)
            ->pluck('nama_siswa', 'kode_siswa');

        $reports = ReportCashtemp::query()
            ->whereIn('id_cashtemp', $rows->pluck('id'))
            ->where('is_deleted', 0)
            ->selectRaw('id_cashtemp, SUM(nominal) as nominal_report')
            ->groupBy('id_cashtemp')
            ->pluck('nominal_report', 'id_cashtemp');

        return $rows->map(function (Cashtemp $cashtemp) use ($cashiers, $employees, $students, $reports): array
        {
            $customerName = $cashtemp->jenis_cust === 'santri'
                ? $students->get($cashtemp->customer, $cashtemp->customer)
                : $employees->get($cashtemp->customer, $cashtemp->customer);

            $nominalReport = (float) $reports->get($cashtemp->id, 0);
            $sisa = round((float) $cashtemp->nominal - $nominalReport, 2);

            return [
                'id' => $cashtemp->id,
                'token' => $cashtemp->token,
                'kode_transaksi' => $cashtemp->kode_transaksi,
                'kode_transaksi_plain' => $cashtemp->kode_transaksi,
                'tanggal' => $cashtemp->tanggal?->format('Y-m-d'),
                'tanggal_format' => $cashtemp->tanggal?->format('d/m/Y'),
                'kasir' => $cashiers->get($cashtemp->created_by, '-'),
                'jenis_cust' => $cashtemp->jenis_cust,
                'customer' => $cashtemp->customer,
                'customer_plain' => $customerName,
                'keterangan' => $cashtemp->keterangan,
                'nominal' => (float) $cashtemp->nominal,
                'nominal_format' => number_format((float) $cashtemp->nominal),
                'nominal_report' => $nominalReport,
                'sisa' => $sisa,
                'sisa_format' => number_format(max(0, $sisa)),
                'status' => $sisa > 0 ? 0 : 1,
                'can_manage' => $sisa > 0,
            ];
        })->filter(fn (array $row): bool => $row['sisa'] > 0)->values()->all();
    }

    public function cashtempCustomerData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis_cust' => ['required', 'in:usk,santri'],
        ]);

        if ($validated['jenis_cust'] === 'santri')
        {
            $items = DB::connection('db_200')
                ->table('data_santri')
                ->selectRaw('kode_siswa as id, nama_siswa as text')
                ->orderBy('nama_siswa')
                ->get();
        }
        else
        {
            $items = DB::connection('db_200')
                ->table('data_karyawan')
                ->selectRaw('no_pegawai as id, nama_pegawai as text')
                ->orderBy('nama_pegawai')
                ->get();
        }

        return response()->json([
            'data' => $items,
        ]);
    }

    public function cashtempCheck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer'],
            'jenis_cust' => ['required', 'in:usk,santri'],
            'customer' => ['required', 'string', 'max:100'],
        ]);

        $kodeUnit = $this->cashflowUnitFilter(null);

        $count = Cashtemp::query()
            ->where('is_deleted', 0)
            ->where('status', 0)
            ->where('jenis_cust', $validated['jenis_cust'])
            ->where('customer', $validated['customer'])
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->when(! empty($validated['id']), function ($query) use ($validated)
            {
                $query->where('id', '<>', $validated['id']);
            })
            ->count();

        return response()->json([
            'jumlah_transaksi' => $count,
            'status' => 'success',
            'message' => 'Pengecekan data transaksi berhasil.',
        ]);
    }

    public function cashtempDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $kodeUnit = $this->cashflowUnitFilter(null);

        $cashtemp = Cashtemp::query()
            ->where('id', $validated['id'])
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->firstOrFail();

        $nominalReport = (float) ReportCashtemp::query()
            ->where('id_cashtemp', $cashtemp->id)
            ->where('is_deleted', 0)
            ->sum('nominal');

        $customerName = $cashtemp->jenis_cust === 'santri'
            ? DB::connection('db_200')->table('data_santri')->where('kode_siswa', $cashtemp->customer)->value('nama_siswa')
            : DB::connection('db_200')->table('data_karyawan')->where('no_pegawai', $cashtemp->customer)->value('nama_pegawai');

        $sisa = round((float) $cashtemp->nominal - $nominalReport, 2);

        return response()->json([
            'id' => $cashtemp->id,
            'token' => $cashtemp->token,
            'kode_transaksi' => $cashtemp->kode_transaksi,
            'tanggal' => $cashtemp->tanggal?->format('Y-m-d'),
            'jenis_cust' => $cashtemp->jenis_cust,
            'customer' => $cashtemp->customer,
            'customer_plain' => $customerName ?? $cashtemp->customer,
            'nominal' => (float) $cashtemp->nominal,
            'nominal_report' => $nominalReport,
            'sisa' => max(0, $sisa),
            'keterangan' => $cashtemp->keterangan,
            'status' => $sisa > 0 ? 0 : 1,
        ]);
    }

    public function cashtempSubmit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'jenis_cust' => ['required', 'in:usk,santri'],
            'customer' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0.01'],
            'keterangan' => ['required', 'string', 'max:2000'],
        ]);

        $sourceUser = $this->sourceUser();
        $kodeUnit = $this->cashflowUnitFilter(null);
        $createUnit = $validated['id'] === 'none'
            ? $this->cashflowCreateUnit($sourceUser, $validated['kode_unit'] ?? null)
            : null;

        if ($validated['jenis_cust'] === 'santri')
        {
            validator($validated, [
                'customer' => ['exists:db_200.data_santri,kode_siswa'],
            ])->validate();
        }
        else
        {
            validator($validated, [
                'customer' => ['exists:db_200.data_karyawan,no_pegawai'],
            ])->validate();
        }

        try
        {
            $cashtemp = DB::connection('db_200')->transaction(function () use ($validated, $sourceUser, $kodeUnit, $createUnit)
            {
                if ($validated['id'] === 'none')
                {
                    $lastInvoice = Cashtemp::query()
                        ->where('kode_unit', $createUnit)
                        ->where('is_deleted', 0)
                        ->whereMonth('tanggal', date('m', strtotime($validated['tanggal'])))
                        ->whereYear('tanggal', date('Y', strtotime($validated['tanggal'])))
                        ->orderByDesc('kode_transaksi')
                        ->lockForUpdate()
                        ->value('kode_transaksi');

                    $sequence = $lastInvoice
                        ? (int) substr((string) $lastInvoice, 1, 3) + 1
                        : 1;

                    $kodeTransaksi = 'c'.sprintf('%03d', $sequence).date('my', strtotime($validated['tanggal']));

                    return Cashtemp::query()->create([
                        'token' => strtoupper(sha1($kodeTransaksi.now()->format('YmdHis'))),
                        'kode_transaksi' => $kodeTransaksi,
                        'tanggal' => $validated['tanggal'],
                        'jenis_cust' => $validated['jenis_cust'],
                        'customer' => $validated['customer'],
                        'nominal' => $validated['nominal'],
                        'keterangan' => $validated['keterangan'],
                        'status' => 0,
                        'kode_unit' => $createUnit,
                        'created_by' => $sourceUser->id,
                    ]);
                }

                $cashtemp = Cashtemp::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if((int) $cashtemp->status === 1, 422, 'Transaksi yang sudah selesai dilaporkan tidak dapat diubah.');

                $oldData = $cashtemp->toArray();

                $cashtemp->fill([
                    'tanggal' => $validated['tanggal'],
                    'jenis_cust' => $validated['jenis_cust'],
                    'customer' => $validated['customer'],
                    'nominal' => $validated['nominal'],
                    'keterangan' => $validated['keterangan'],
                    'updated_by' => $sourceUser->id,
                ]);
                $cashtemp->save();

                LogCashTransaction::query()->create([
                    'type' => 'cashtemp',
                    'id_transaksi' => $cashtemp->id,
                    'author' => $sourceUser->id,
                    'activity' => 'Mengubah Data Transaksi. Data Old: '.json_encode($oldData).' <=> Data Ubah: '.json_encode($cashtemp->toArray()),
                ]);

                return $cashtemp;
            });

            return response()->json([
                'id' => $cashtemp->id,
                'status' => 'success',
                'title' => 'Kas Sementara berhasil disimpan',
                'message' => 'Data kas sementara berhasil disimpan.',
                'kode_transaksi' => $cashtemp->kode_transaksi,
                'nominal' => (float) $cashtemp->nominal,
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data kas sementara belum berhasil disimpan.',
                'hint' => 'Periksa kembali penerima, nominal, keperluan, dan unit transaksi.',
            ], 422);
        }
    }

    public function cashtempDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit)
            {
                $cashtemp = Cashtemp::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $cashtemp->update([
                    'is_deleted' => 1,
                    'deleted_by' => $actorId,
                    'deleted_at' => now(),
                ]);

                LogCashTransaction::query()->create([
                    'type' => 'cashtemp',
                    'id_transaksi' => $cashtemp->id,
                    'author' => $actorId,
                    'activity' => 'Menghapus data transaksi',
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Data kas sementara berhasil dihapus.',
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data kas sementara belum berhasil dihapus.',
            ], 422);
        }
    }

    public function cashtempReportHistory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $kodeUnit = $this->cashflowUnitFilter(null);

        $cashtemp = Cashtemp::query()
            ->where('id', $validated['id'])
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->firstOrFail();

        $reports = DB::connection('db_200')
            ->table('report_cashtemp as report')
            ->leftJoin('users as receiver', 'receiver.id', '=', 'report.created_by')
            ->where('report.id_cashtemp', $cashtemp->id)
            ->where(function ($query)
            {
                $query->whereNull('report.is_deleted')
                    ->orWhere('report.is_deleted', 0);
            })
            ->orderByDesc('report.id')
            ->get([
                'report.id',
                'report.tanggal_report',
                'report.created_at',
                'report.pelapor',
                'report.keterangan',
                'report.nominal',
                'report.created_by',
                'receiver.nama as diterima_oleh',
            ]);

        $history = $reports->map(function ($report): array
        {
            $tanggal = $report->tanggal_report ?: $report->created_at;
            $tanggalTimestamp = $tanggal ? strtotime((string) $tanggal) : false;

            return [
                'id' => (int) $report->id,
                'tanggal' => $tanggalTimestamp ? date('Y-m-d', $tanggalTimestamp) : '-',
                'tanggal_format' => $tanggalTimestamp ? date('d/m/Y', $tanggalTimestamp) : '-',
                'pelapor' => $report->pelapor ?? '-',
                'keterangan' => $report->keterangan,
                'nominal' => (float) $report->nominal,
                'diterima_oleh' => $report->diterima_oleh ?? '-',
            ];
        })->values();

        $nominalReported = (float) $reports->sum('nominal');
        $sisa = round((float) $cashtemp->nominal - $nominalReported, 2);

        return response()->json([
            'data' => $history,
            'nominal_report' => $nominalReported,
            'sisa' => max(0, $sisa),
        ]);
    }

    public function cashtempAccept(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'nominal_report' => ['required', 'numeric', 'min:0.01'],
            'tanggal_report' => ['required', 'date'],
            'pelapor' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit)
            {
                $cashtemp = Cashtemp::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $nominalReported = (float) ReportCashtemp::query()
                    ->where('id_cashtemp', $cashtemp->id)
                    ->where('is_deleted', 0)
                    ->sum('nominal');
                $nominalRemaining = round((float) $cashtemp->nominal - $nominalReported, 2);
                $nominalReport = round((float) $validated['nominal_report'], 2);

                abort_if($nominalRemaining <= 0, 422, 'Kas sementara ini sudah tidak memiliki sisa bon.');
                abort_if($nominalReport > $nominalRemaining, 422, 'Nominal laporan melebihi sisa bon yang belum dilaporkan.');

                $saldoAwal = DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('kasir', $actorId)
                    ->orderByDesc('tanggal')
                    ->lockForUpdate()
                    ->first();

                abort_if(! $saldoAwal, 422, 'Saldo kas awal kasir belum tersedia.');

                $nominalOld = (float) $saldoAwal->nominal_kas;
                $nominalNew = $nominalOld + $nominalReport;

                DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('id', $saldoAwal->id)
                    ->update([
                        'nominal_kas' => $nominalNew,
                        'updated_at' => now(),
                    ]);

                ReportCashtemp::query()->create([
                    'id_cashtemp' => $cashtemp->id,
                    'tanggal_report' => $validated['tanggal_report'],
                    'pelapor' => $validated['pelapor'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'nominal' => $nominalReport,
                    'created_by' => $actorId,
                    'saldo_awal_id' => $saldoAwal->id,
                    'is_deleted' => 0,
                ]);

                $nominalReportedNew = round($nominalReported + $nominalReport, 2);
                $cashtemp->update([
                    'status' => $nominalReportedNew >= (float) $cashtemp->nominal ? 1 : 0,
                    'updated_by' => $actorId,
                ]);

                LogCashTransaction::query()->create([
                    'type' => 'cashtemp',
                    'id_transaksi' => $cashtemp->id,
                    'author' => $actorId,
                    'activity' => 'Menerima laporan kas sementara dari '.$validated['pelapor'].' pada '.date('d/m/Y', strtotime($validated['tanggal_report'])).' dengan nominal '.number_format($nominalReport),
                ]);

                LogCashTransaction::query()->create([
                    'type' => 'saldo_awal',
                    'id_transaksi' => $saldoAwal->id,
                    'author' => $actorId,
                    'activity' => 'Saldo awal kasir bertambah dari laporan kas sementara. Saldo lama: '.number_format($nominalOld).' => saldo baru: '.number_format($nominalNew),
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Laporan kas sementara berhasil diterima.',
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Laporan kas sementara belum berhasil diterima.',
            ], 422);
        }
    }

    public function cashtempReportUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'tanggal_report' => ['required', 'date'],
            'nominal_report' => ['required', 'numeric', 'min:0.01'],
            'pelapor' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit)
            {
                $report = ReportCashtemp::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->lockForUpdate()
                    ->firstOrFail();

                $cashtemp = Cashtemp::query()
                    ->where('id', $report->id_cashtemp)
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $nominalOldReport = (float) $report->nominal;
                $nominalNewReport = round((float) $validated['nominal_report'], 2);
                $nominalOtherReports = (float) ReportCashtemp::query()
                    ->where('id_cashtemp', $cashtemp->id)
                    ->where('is_deleted', 0)
                    ->where('id', '<>', $report->id)
                    ->sum('nominal');
                $nominalRemaining = round((float) $cashtemp->nominal - $nominalOtherReports, 2);

                abort_if($nominalNewReport > $nominalRemaining, 422, 'Nominal laporan melebihi sisa bon setelah memperhitungkan riwayat lainnya.');

                $saldoAwal = DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('id', $report->saldo_awal_id)
                    ->lockForUpdate()
                    ->first();

                if (! $saldoAwal)
                {
                    $saldoAwal = DB::connection('db_200')
                        ->table('saldo_awal')
                        ->where('kasir', $report->created_by)
                        ->orderByDesc('tanggal')
                        ->lockForUpdate()
                        ->first();
                }

                abort_if(! $saldoAwal, 422, 'Saldo kasir untuk laporan ini tidak ditemukan.');

                $nominalOldBalance = (float) $saldoAwal->nominal_kas;
                $nominalNewBalance = $nominalOldBalance - $nominalOldReport + $nominalNewReport;

                DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('id', $saldoAwal->id)
                    ->update([
                        'nominal_kas' => $nominalNewBalance,
                        'updated_at' => now(),
                    ]);

                $report->update([
                    'tanggal_report' => $validated['tanggal_report'],
                    'pelapor' => $validated['pelapor'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'nominal' => $nominalNewReport,
                    'updated_by' => $actorId,
                    'saldo_awal_id' => $saldoAwal->id,
                ]);

                $nominalReported = (float) ReportCashtemp::query()
                    ->where('id_cashtemp', $cashtemp->id)
                    ->where('is_deleted', 0)
                    ->sum('nominal');

                $cashtemp->update([
                    'status' => $nominalReported >= (float) $cashtemp->nominal ? 1 : 0,
                    'updated_by' => $actorId,
                ]);

                LogCashTransaction::query()->create([
                    'type' => 'cashtemp',
                    'id_transaksi' => $cashtemp->id,
                    'author' => $actorId,
                    'activity' => 'Mengubah riwayat laporan kas sementara #'.$report->id.'. Nominal: '.number_format($nominalOldReport).' => '.number_format($nominalNewReport),
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Riwayat laporan berhasil diperbarui.',
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Riwayat laporan belum berhasil diperbarui.',
            ], 422);
        }
    }

    public function cashtempReportDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit)
            {
                $report = ReportCashtemp::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->lockForUpdate()
                    ->firstOrFail();

                $cashtemp = Cashtemp::query()
                    ->where('id', $report->id_cashtemp)
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                $saldoAwal = DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('id', $report->saldo_awal_id)
                    ->lockForUpdate()
                    ->first();

                if (! $saldoAwal)
                {
                    $saldoAwal = DB::connection('db_200')
                        ->table('saldo_awal')
                        ->where('kasir', $report->created_by)
                        ->orderByDesc('tanggal')
                        ->lockForUpdate()
                        ->first();
                }

                abort_if(! $saldoAwal, 422, 'Saldo kasir untuk laporan ini tidak ditemukan.');

                $nominalOldBalance = (float) $saldoAwal->nominal_kas;
                $nominalNewBalance = $nominalOldBalance - (float) $report->nominal;

                DB::connection('db_200')
                    ->table('saldo_awal')
                    ->where('id', $saldoAwal->id)
                    ->update([
                        'nominal_kas' => $nominalNewBalance,
                        'updated_at' => now(),
                    ]);

                $report->update([
                    'is_deleted' => 1,
                    'deleted_by' => $actorId,
                    'deleted_at' => now(),
                    'updated_by' => $actorId,
                ]);

                $nominalReported = (float) ReportCashtemp::query()
                    ->where('id_cashtemp', $cashtemp->id)
                    ->where('is_deleted', 0)
                    ->sum('nominal');

                $cashtemp->update([
                    'status' => $nominalReported >= (float) $cashtemp->nominal ? 1 : 0,
                    'updated_by' => $actorId,
                ]);

                LogCashTransaction::query()->create([
                    'type' => 'cashtemp',
                    'id_transaksi' => $cashtemp->id,
                    'author' => $actorId,
                    'activity' => 'Menghapus riwayat laporan kas sementara #'.$report->id.' dengan nominal '.number_format((float) $report->nominal),
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Riwayat laporan berhasil dihapus.',
            ]);
        }
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Riwayat laporan belum berhasil dihapus.',
            ], 422);
        }
    }

    public function cashtempPrint(string $token): View
    {
        $kodeUnit = $this->cashflowUnitFilter(null);

        $cashtemp = Cashtemp::query()
            ->where('token', $token)
            ->where('is_deleted', 0)
            ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
            {
                $query->where('kode_unit', $kodeUnit);
            })
            ->firstOrFail();

        $customer = $cashtemp->jenis_cust === 'santri'
            ? DB::connection('db_200')->table('data_santri')->where('kode_siswa', $cashtemp->customer)->value('nama_siswa')
            : DB::connection('db_200')->table('data_karyawan')->where('no_pegawai', $cashtemp->customer)->value('nama_pegawai');

        $cashier = DB::connection('db_200')
            ->table('users_simpia')
            ->where('id', $cashtemp->created_by)
            ->value('nama');

        return view('cashflow.print-cashtemp', [
            'data' => $cashtemp,
            'customer' => $customer ?? $cashtemp->customer,
            'cashier' => $cashier ?? '-',
            'terbilang' => $this->terbilang((int) $cashtemp->nominal).' rupiah',
            'tanggalCetak' => $this->formatTanggalIndonesia($cashtemp->created_at),
        ]);
    }

    public function customerData(): JsonResponse
    {
        $data = DB::connection('db_200')
            ->table('customer')
            ->select('id', 'nama_customer as text')
            ->orderBy('nama_customer')
            ->get();

        return response()->json([
            'data' => $data,
        ]);
    }

    public function customerSubmit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_customer' => ['required', 'string', 'max:255'],
        ]);

        $sourceUser = $this->sourceUser();

        $customer = Customer::query()->create([
            'nama_customer' => $validated['nama_customer'],
            'created_by' => $sourceUser->id,
        ]);

        $customerId = $customer->id;

        return response()->json([
            'id' => $customerId,
            'text' => $validated['nama_customer'],
            'status' => 'success',
            'message' => 'Customer berhasil ditambahkan.',
        ]);
    }

    public function cashinDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $cashin = Cashin::query()
            ->where('id', $validated['id'])
            ->where('is_deleted', 0)
            ->firstOrFail();

        return response()->json([
            'id' => $cashin->id,
            'kode_transaksi' => $cashin->kode_transaksi,
            'tanggal' => $cashin->tanggal?->format('Y-m-d'),
            'customer' => $cashin->customer,
            'nominal' => (float) $cashin->nominal,
            'keterangan' => $cashin->keterangan,
            'deskripsi' => $cashin->deskripsi ?? [],
            'status' => (int) $cashin->status,
        ]);
    }

    public function cashinSubmit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string'],
            'kode_unit' => ['nullable', 'string', 'max:100'],
            'no_invoice' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'customer' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
            'nominal_1' => ['nullable', 'numeric', 'min:0'],
            'nominal_2' => ['nullable', 'numeric', 'min:0'],
            'nominal_3' => ['nullable', 'numeric', 'min:0'],
            'nominal_4' => ['nullable', 'numeric', 'min:0'],
            'nominal_5' => ['nullable', 'numeric', 'min:0'],
            'nominal_6' => ['nullable', 'numeric', 'min:0'],
        ]);

        $sourceUser = $this->sourceUser();
        $createUnit = $validated['id'] === 'none'
            ? $this->cashflowCreateUnit($sourceUser, $validated['kode_unit'] ?? null)
            : null;
        $kodeUnit = $this->cashflowUnitFilter($validated['kode_unit'] ?? null);

        $deskripsi = [];

        for ($index = 1; $index <= 6; $index++) {
            $deskripsi[] = [
                'no_bukti_'.$index => $request->input('no_bukti_'.$index),
                'akun_'.$index => $request->input('akun_'.$index),
                'deskripsi_'.$index => $request->input('deskripsi_'.$index),
                'nominal_'.$index => (float) $request->input('nominal_'.$index, 0),
            ];
        }

        $nominal = collect(range(1, 6))
            ->sum(fn (int $index) => (float) $request->input('nominal_'.$index, 0));

        try {
            $cashin = DB::connection('db_200')->transaction(function () use ($validated, $request, $sourceUser, $createUnit, $kodeUnit, $deskripsi, $nominal) {
                if ($validated['id'] === 'none') {
                    $count = Cashin::query()
                        ->where('kode_unit', $createUnit)
                        ->whereMonth('tanggal', date('m', strtotime($validated['tanggal'])))
                        ->whereYear('tanggal', date('Y', strtotime($validated['tanggal'])))
                        ->count();

                    if ($count === 0) {
                        $sequence = 1;
                    } else {
                        $lastInvoice = Cashin::query()
                            ->where('kode_unit', $createUnit)
                            ->whereMonth('tanggal', date('m', strtotime($validated['tanggal'])))
                            ->whereYear('tanggal', date('Y', strtotime($validated['tanggal'])))
                            ->max('kode_transaksi');

                        $sequence = (int) substr((string) $lastInvoice, 1, 2) + 1;
                    }

                    $kodeTransaksi = 'm'.sprintf('%02d', $sequence).date('my', strtotime($validated['tanggal']));

                    return Cashin::query()->create([
                        'kode_transaksi' => $kodeTransaksi,
                        'token' => sha1($kodeTransaksi.now()->format('YmdHis')),
                        'tanggal' => $validated['tanggal'],
                        'customer' => $validated['customer'],
                        'nominal' => $nominal,
                        'keterangan' => $request->input('keterangan'),
                        'deskripsi' => $deskripsi,
                        'status' => 0,
                        'kode_unit' => $createUnit,
                        'created_by' => $sourceUser->id,
                    ]);
                }

                $cashin = Cashin::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->firstOrFail();

                abort_if((int) $cashin->status === 1, 422, 'Transaksi sudah diproses dan tidak dapat diubah.');

                $oldData = $cashin->toArray();

                $cashin->fill([
                    'kode_transaksi' => $validated['no_invoice'] ?: $cashin->kode_transaksi,
                    'customer' => $validated['customer'],
                    'nominal' => $nominal,
                    'keterangan' => $request->input('keterangan'),
                    'deskripsi' => $deskripsi,
                    'status' => 0,
                    'updated_by' => $sourceUser->id,
                ]);
                $cashin->save();

                LogCashTransaction::query()->create([
                    'type' => 'cashin',
                    'id_transaksi' => $cashin->id,
                    'author' => $sourceUser->id,
                    'activity' => 'Mengubah Data Transaksi. Data Old: '.json_encode($oldData).' <=> Data Ubah: '.json_encode([
                        'kode_transaksi' => $cashin->kode_transaksi,
                        'nominal' => $cashin->nominal,
                        'keterangan' => $cashin->keterangan,
                        'deskripsi' => $cashin->deskripsi,
                    ]),
                ]);

                return $cashin;
            });

            return response()->json([
                'id' => $cashin->id,
                'status' => 'success',
                'title' => 'BKM berhasil disimpan',
                'message' => 'Data transaksi masuk berhasil disimpan.',
                'kode_transaksi' => $cashin->kode_transaksi,
                'nominal' => (float) $cashin->nominal,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data BKM belum berhasil disimpan.',
                'hint' => 'Periksa kembali customer, rincian nominal, dan unit transaksi.',
            ], 422);
        }
    }

    public function cashinDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $actorId = $this->cashflowActorId();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try {
            DB::connection('db_200')->transaction(function () use ($validated, $actorId, $kodeUnit) {
                $cashin = Cashin::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
                    ->when($kodeUnit !== null, function ($query) use ($kodeUnit)
                    {
                        $query->where('kode_unit', $kodeUnit);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if((int) $cashin->status === 1, 422, 'Transaksi sudah diproses ke akunting.');
$invoice = $cashin->kode_transaksi;

                $laterRows = Cashin::query()
                    ->where('kode_unit', $cashin->kode_unit)
                    ->where('is_deleted', 0)
                    ->where('kode_transaksi', '>', $invoice)
                    ->whereMonth('tanggal', now()->month)
                    ->whereYear('tanggal', now()->year)
                    ->orderBy('kode_transaksi')
                    ->get();

                foreach ($laterRows as $row) {
                    $sequence = max(0, (int) substr($row->kode_transaksi, 1, 2) - 1);
                    $row->kode_transaksi = 'm'.sprintf('%02d', $sequence).now()->format('my');
                    $row->save();
                }

                $cashin->is_deleted = 1;
                $cashin->deleted_by = $actorId;
                $cashin->deleted_at = now();
                $cashin->kode_transaksi = 'DEL'.now()->format('YmdHis');
                $cashin->save();

                LogCashTransaction::query()->create([
                    'type' => 'cashin',
                    'id_transaksi' => $cashin->id,
                    'author' => $actorId,
                    'activity' => 'Menghapus data transaksi',
                ]);
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Data BKM berhasil dihapus.',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function autoSortBkm(): JsonResponse
    {
        try {
            $sourceUser = $this->sourceUser();

            DB::connection('db_200')->transaction(function () {
                $rows = Cashin::query()
                    ->where('is_deleted', 0)
                    ->whereMonth('tanggal', now()->month)
                    ->whereYear('tanggal', now()->year)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($rows as $cashin) {
                    $cashin->kode_transaksi = '000000000';
                    $cashin->save();
                }

                foreach ($rows as $index => $cashin) {
                    $cashin->kode_transaksi = 'm'.sprintf('%02d', $index + 1).now()->format('my');
                    $cashin->save();
                }
            });

            return response()->json([
                'status' => 'success',
                'title' => 'Proses Sukses',
                'message' => 'Nomor BKM berhasil diurutkan kembali.',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Nomor BKM belum dapat diurutkan. Silakan coba kembali.',
            ], 422);
        }
    }

    public function cashinPrint(string $token): View
    {
        $cashin = Cashin::query()
            ->where('token', $token)
            ->where('is_deleted', 0)
            ->firstOrFail();

        $cashier = DB::connection('db_200')
            ->table('users_simpia')
            ->where('id', $cashin->created_by)
            ->value('nama');

        return view('cashflow.print-cashin', [
            'data' => $cashin,
            'cashier' => $cashier ?? '-',
            'terbilang' => $this->terbilang((int) $cashin->nominal).' rupiah',
            'tanggalCetak' => $this->formatTanggalIndonesia($cashin->tanggal),
        ]);
    }

    private function terbilang(int $number): string
    {
        if ($number === 0) {
            return 'Nol';
        }

        $words = [
            '',
            'satu',
            'dua',
            'tiga',
            'empat',
            'lima',
            'enam',
            'tujuh',
            'delapan',
            'sembilan',
            'sepuluh',
            'sebelas',
        ];

        if ($number < 0) {
            return 'Minus '.$this->terbilang(abs($number));
        }

        if ($number < 12) {
            return $words[$number];
        }

        if ($number < 20) {
            return $this->terbilang($number - 10).' belas';
        }

        if ($number < 100) {
            $result = $this->terbilang(intdiv($number, 10)).' puluh';
            $remainder = $number % 10;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 200) {
            $result = 'seratus';
            $remainder = $number - 100;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 1000) {
            $result = $this->terbilang(intdiv($number, 100)).' ratus';
            $remainder = $number % 100;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 2000) {
            $result = 'seribu';
            $remainder = $number - 1000;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 1000000) {
            $result = $this->terbilang(intdiv($number, 1000)).' ribu';
            $remainder = $number % 1000;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 1000000000) {
            $result = $this->terbilang(intdiv($number, 1000000)).' juta';
            $remainder = $number % 1000000;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        if ($number < 1000000000000) {
            $result = $this->terbilang(intdiv($number, 1000000000)).' miliar';
            $remainder = $number % 1000000000;

            return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
        }

        $result = $this->terbilang(intdiv($number, 1000000000000)).' triliun';
        $remainder = $number % 1000000000000;

        return $remainder > 0 ? $result.' '.$this->terbilang($remainder) : $result;
    }

    private function formatTanggalIndonesia($date): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $date->format('d').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    }


    private function cashflowUnitFilter(?string $requestedUnit): ?string
    {
        if (auth()->user()->isSuperAdmin()) {
            return $requestedUnit !== null && $requestedUnit !== '' ? $requestedUnit : null;
        }

        return (string) ($this->sourceUser()->kode_unit ?? '');
    }

    private function cashflowUnitOptions()
    {
        $userUnits = DB::connection('db_200')
            ->table('users_simpia')
            ->whereNotNull('kode_unit')
            ->where('kode_unit', '<>', '')
            ->distinct()
            ->pluck('kode_unit');

        $cashinUnits = Cashin::query()
            ->whereNotNull('kode_unit')
            ->where('kode_unit', '<>', '')
            ->distinct()
            ->pluck('kode_unit');

        $cashoutUnits = Cashout::query()
            ->whereNotNull('kode_unit')
            ->where('kode_unit', '<>', '')
            ->distinct()
            ->pluck('kode_unit');

        $cashtempUnits = Cashtemp::query()
            ->whereNotNull('kode_unit')
            ->where('kode_unit', '<>', '')
            ->distinct()
            ->pluck('kode_unit');

        return $userUnits
            ->merge($cashinUnits)
            ->merge($cashoutUnits)
            ->merge($cashtempUnits)
            ->unique()
            ->sort()
            ->values();
    }

    private function cashflowActorId(): int
    {
        $username = mb_strtolower(trim((string) auth()->user()->username));

        $userId = DB::connection('db_200')
            ->table('users_simpia')
            ->whereRaw('LOWER(TRIM(username)) = ?', [$username])
            ->value('id');

        if ($userId === null)
        {
            throw ValidationException::withMessages([
                'kode_unit' => 'Data pegawai Anda belum ditemukan. Silakan hubungi administrator.',
            ]);
        }

        return (int) $userId;
    }

    private function sourceUser(): object
    {
        $username = mb_strtolower(trim((string) auth()->user()->username));

        $user = DB::connection('db_200')
            ->table('users_simpia')
            ->whereRaw('LOWER(TRIM(username)) = ?', [$username])
            ->first([
                'id',
                'no_pegawai',
                'kode_unit',
            ]);

        if (! $user) {
            throw ValidationException::withMessages([
                'kode_unit' => 'Data pegawai Anda belum ditemukan. Silakan hubungi administrator.',
            ]);
        }

        return $user;
    }

    private function cashflowCreateUnit(object $sourceUser, ?string $requestedUnit): string
    {
        $kodeUnit = trim((string) ($requestedUnit ?? ''));

        if (auth()->user()->isSuperAdmin() && $kodeUnit === '') {
            $kodeUnit = trim((string) ($sourceUser->kode_unit ?? ''));
        }

        if (! auth()->user()->isSuperAdmin()) {
            $kodeUnit = trim((string) ($sourceUser->kode_unit ?? ''));
        }

        if ($kodeUnit === '') {
            throw ValidationException::withMessages([
                'kode_unit' => 'Unit transaksi belum ditentukan. Pilih unit terlebih dahulu sebelum menyimpan transaksi.',
            ]);
        }

        if (auth()->user()->isSuperAdmin() && ! $this->cashflowUnitOptions()->contains(fn ($unit) => (string) $unit === $kodeUnit)) {
            throw ValidationException::withMessages([
                'kode_unit' => 'Unit yang dipilih tidak tersedia. Silakan pilih unit lain.',
            ]);
        }

        return $kodeUnit;
    }
}
