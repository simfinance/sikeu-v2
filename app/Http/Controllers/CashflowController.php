<?php

namespace App\\Http\\Controllers;

use Illuminate\\View\\View;

class CashflowController extends Controller
{
    public function index(): View
    {
        return view('cashflow.index', [
            'subtitle' => 'Transaksi masuk, transaksi keluar, kas sementara, dan pengajuan.',
        ]);
    }
}
