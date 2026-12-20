<?php

namespace App\Http\Controllers;

use App\Models\Cashin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class CashflowController extends Controller
{
    public function index(): View
    {
        return view('cashflow.index', [
            'subtitle' => 'Transaksi masuk, transaksi keluar, kas sementara, dan pengajuan.',
        ]);
    }

    public function cashinData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
            'user' => ['nullable', 'string'],
        ]);

        $sourceUser = DB::connection('db_200')
            ->table('users')
            ->where('user', $request->user()->username)
            ->first();

        abort_unless($sourceUser, 403);

        $rows = Cashin::query()
            ->where('is_deleted', 0)
            ->where('kode_unit', $sourceUser->kode_unit ?? null)
            ->whereBetween('tanggal', [$validated['start'], $validated['end']])
            ->when(($validated['user'] ?? 'all') !== 'all', fn ($query) => $query->where('created_by', $validated['user']))
            ->orderBy('kode_transaksi')
            ->get();

        $cashiers = DB::connection('db_200')
            ->table('users')
            ->whereIn('id', $rows->pluck('created_by')->filter()->unique())
            ->pluck('nama', 'id');

        return response()->json($rows->map(fn (Cashin $cashin): array => [
            'id' => $cashin->id,
            'token' => $cashin->token,
            'kode_transaksi_plain' => $cashin->kode_transaksi,
            'tanggal_format' => $cashin->tanggal?->format('d/m/Y'),
            'kasir' => $cashiers->get($cashin->created_by, '-'),
            'customer' => $cashin->customer,
            'keterangan' => $cashin->keterangan,
            'nominal_format' => number_format((float) $cashin->nominal, 0, ',', '.'),
            'status' => (int) $cashin->status,
            'created_by' => $cashin->created_by,
        ]));
    }

    public function autoSortBkm(): JsonResponse
    {
        try {
            $sourceUser = DB::connection('db_200')
                ->table('users')
                ->where('user', auth()->user()->username)
                ->first();

            abort_unless($sourceUser, 403);

            $rows = Cashin::query()
                ->where('kode_unit', $sourceUser->kode_unit ?? null)
                ->where('is_deleted', 0)
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->orderBy('id')
                ->get();

            foreach ($rows as $index => $cashin) {
                $cashin->kode_transaksi = 'm'.sprintf('%02d', $index + 1).now()->format('my');
                $cashin->save();
            }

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
            ], 500);
        }
    }
}
