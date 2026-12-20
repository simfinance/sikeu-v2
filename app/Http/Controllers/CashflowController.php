<?php

namespace App\Http\Controllers;

use App\Models\Cashin;
use App\Models\Cashout;
use App\Models\CashoutDetail;
use App\Models\Customer;
use App\Models\LogCashTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        return view('cashflow.index', [
            'cashinRows' => $cashinRows,
            'cashoutRows' => $cashoutRows,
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
            ->table('users')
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
            ->table('users')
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
            $cashout = DB::connection('db_200')->transaction(function () use ($validated, $request, $sourceUser, $kodeUnit, $deskripsi, $nominal)
            {
                if ($validated['id'] === 'none')
                {
                    $tanggal = $validated['tanggal'];
                    $lastInvoice = Cashout::query()
                        ->where('kode_unit', $sourceUser->kode_unit)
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
                        'kode_unit' => $sourceUser->kode_unit,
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
                'title' => 'Proses Sukses',
                'message' => 'Data BKK berhasil disimpan.',
            ]);
}
        catch (Throwable $exception)
        {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data BKK belum berhasil disimpan. Silakan periksa kembali isian Anda.',
            ], 422);
        }
    }

    public function cashoutDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $sourceUser = $this->sourceUser();
        $kodeUnit = $this->cashflowUnitFilter(null);

        try
        {
            DB::connection('db_200')->transaction(function () use ($validated, $sourceUser, $kodeUnit)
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
                $cashout->deleted_by = $sourceUser->id;
                $cashout->deleted_at = now();
                $cashout->kode_transaksi = 'DEL'.now()->format('YmdHis');
                $cashout->save();

                CashoutDetail::query()
                    ->where('cashout_id', $cashout->id)
                    ->update(['is_deleted' => 1]);

                LogCashTransaction::query()->create([
                    'type' => 'cashout',
                    'id_transaksi' => $cashout->id,
                    'author' => $sourceUser->id,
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
            ->table('users')
            ->where('id', $cashout->created_by)
            ->value('nama');

        return view('cashflow.print-cashout', [
            'data' => $cashout,
            'cashier' => $cashier ?? '-',
            'terbilang' => $this->terbilang((int) $cashout->nominal).' Rupiah',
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
            $cashin = DB::connection('db_200')->transaction(function () use ($validated, $request, $sourceUser, $deskripsi, $nominal) {
                if ($validated['id'] === 'none') {
                    $count = Cashin::query()
                        ->where('kode_unit', $sourceUser->kode_unit)
                        ->whereMonth('tanggal', now()->month)
                        ->whereYear('tanggal', now()->year)
                        ->count();

                    if ($count === 0) {
                        $sequence = 1;
                    } else {
                        $lastInvoice = Cashin::query()
                            ->where('kode_unit', $sourceUser->kode_unit)
                            ->whereMonth('tanggal', now()->month)
                            ->whereYear('tanggal', now()->year)
                            ->max('kode_transaksi');

                        $sequence = (int) substr((string) $lastInvoice, 1, 2) + 1;
                    }

                    $kodeTransaksi = 'm'.sprintf('%02d', $sequence).now()->format('my');

                    return Cashin::query()->create([
                        'kode_transaksi' => $kodeTransaksi,
                        'token' => sha1($kodeTransaksi.now()->format('YmdHis')),
                        'tanggal' => $validated['tanggal'],
                        'customer' => $validated['customer'],
                        'nominal' => $nominal,
                        'keterangan' => $request->input('keterangan'),
                        'deskripsi' => $deskripsi,
                        'status' => 0,
                        'kode_unit' => $sourceUser->kode_unit,
                        'created_by' => $sourceUser->id,
                    ]);
                }

                $cashin = Cashin::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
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
                'title' => 'Proses Sukses',
                'message' => 'Data BKM berhasil disimpan.',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'title' => 'Proses Gagal',
                'message' => 'Data BKM belum berhasil disimpan. Silakan periksa kembali isian Anda.',
            ], 422);
        }
    }

    public function cashinDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $sourceUser = $this->sourceUser();

        try {
            DB::connection('db_200')->transaction(function () use ($validated, $sourceUser) {
                $cashin = Cashin::query()
                    ->where('id', $validated['id'])
                    ->where('is_deleted', 0)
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
                $cashin->deleted_by = $sourceUser->id;
                $cashin->deleted_at = now();
                $cashin->kode_transaksi = 'DEL'.now()->format('YmdHis');
                $cashin->save();

                LogCashTransaction::query()->create([
                    'type' => 'cashin',
                    'id_transaksi' => $cashin->id,
                    'author' => $sourceUser->id,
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
            ->table('users')
            ->where('id', $cashin->created_by)
            ->value('nama');

        return view('cashflow.print-cashin', [
            'data' => $cashin,
            'cashier' => $cashier ?? '-',
            'terbilang' => $this->terbilang((int) $cashin->nominal).' Rupiah',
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
            'Satu',
            'Dua',
            'Tiga',
            'Empat',
            'Lima',
            'Enam',
            'Tujuh',
            'Delapan',
            'Sembilan',
            'Sepuluh',
            'Sebelas',
        ];

        if ($number < 12) {
            return $words[$number];
        }

        if ($number < 20) {
            return $this->terbilang($number - 10).' Belas';
        }

        if ($number < 100) {
            return $this->terbilang(intdiv($number, 10)).' Puluh '.$this->terbilang($number % 10);
        }

        if ($number < 200) {
            return 'Seratus '.$this->terbilang($number - 100);
        }

        if ($number < 1000) {
            return $this->terbilang(intdiv($number, 100)).' Ratus '.$this->terbilang($number % 100);
        }

        if ($number < 2000) {
            return 'Seribu '.$this->terbilang($number - 1000);
        }

        if ($number < 1000000) {
            return $this->terbilang(intdiv($number, 1000)).' Ribu '.$this->terbilang($number % 1000);
        }

        if ($number < 1000000000) {
            return $this->terbilang(intdiv($number, 1000000)).' Juta '.$this->terbilang($number % 1000000);
        }

        return $this->terbilang(intdiv($number, 1000000000)).' Miliar '.$this->terbilang($number % 1000000000);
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

        return $cashinUnits
            ->merge($cashoutUnits)
            ->unique()
            ->sort()
            ->values();
    }

    private function sourceUser(): object
    {
        $user = DB::connection('db_200')
            ->table('users')
            ->where('user', auth()->user()->username)
            ->first();

        return $user ?? (object) [
            'id' => auth()->id(),
            'kode_unit' => null,
        ];
    }
}
