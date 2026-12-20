<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Kas Keluar - {{ $data->kode_transaksi }}</title>
    @vite('resources/css/pages/cashin-print.css')
    @vite('resources/js/pages/cashin-print.js')
    @brandHead
</head>
<body>
    <main class="cashin-print-page">
        <header class="cashin-print-header">
            <div>
                @if($data->kode_unit == '002')
                    <h1>Pesantren Islam Al Irsyad Putri</h1>
                    <p>Butuh Tengaran Kab Semarang</p>
                    <p>Salatiga Telp. (0298) 3405355</p>
                @else
                    <h1>Pesantren Islam Al Irsyad</h1>
                    <p>Butuh Tengaran Kab Semarang</p>
                    <p>Salatiga Telp. (0298) 321658</p>
                @endif
            </div>

            <table class="cashin-print-number">
                <tbody>
                    <tr>
                        <th>Number</th>
                        <td>{{ $data->kode_transaksi }}</td>
                    </tr>
                    <tr>
                        <th>Date</th>
                        <td>{{ $data->tanggal?->format('d/m/Y') }}</td>
                    </tr>
                </tbody>
            </table>
        </header>

        <h2 class="cashin-print-title">Evidence Of Disbursements Cash</h2>

        <table class="cashin-print-summary">
            <tbody>
                <tr>
                    <th>Given To</th>
                    <td>{{ $data->customer }}</td>
                </tr>
                <tr>
                    <th>Amount</th>
                    <td>Rp. {{ number_format((float) $data->nominal, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th>Be Regarded</th>
                    <td>{{ $terbilang }}</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td>{{ $data->keterangan }}</td>
                </tr>
            </tbody>
        </table>

        <table class="cashin-print-details">
            <thead>
                <tr>
                    <th>Proof No.</th>
                    <th>Account</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data->deskripsi ?? [] as $index => $detail)
                    @php
                        $number = $index + 1;
                    @endphp
                    <tr>
                        <td>{{ $detail['no_bukti_'.$number] ?? '' }}</td>
                        <td>{{ $detail['akun_'.$number] ?? '' }}</td>
                        <td>{{ $detail['deskripsi_'.$number] ?? '' }}</td>
                        <td class="text-right">
                            @if((float) ($detail['nominal_'.$number] ?? 0) > 0)
                                {{ number_format((float) $detail['nominal_'.$number], 0, ',', '.') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
                @for($index = count($data->deskripsi ?? []); $index < 6; $index++)
                    <tr>
                        <td>&nbsp;</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
                <tr>
                    <th colspan="3">Total</th>
                    <th class="text-right">{{ number_format((float) $data->nominal, 0, ',', '.') }}</th>
                </tr>
            </tbody>
        </table>

        <p class="cashin-print-date">Tengaran, {{ $tanggalCetak }}</p>

        <section class="cashin-print-signatures">
            <div>
                <span>Approved By,</span>
                <strong>
                    @if($data->kode_unit === '002')
                        Head of Female Boarding School
                    @else
                        Finance Director
                    @endif
                </strong>
            </div>
            <div>
                <span>Checked By,</span>
                <strong>Accounting &amp; Finance Head Division</strong>
            </div>
            <div>
                <span>Issued By,</span>
                <strong>{{ $cashier }}</strong>
            </div>
            <div>
                <span>Received By,</span>
                <strong>{{ $data->customer }}</strong>
            </div>
        </section>
    </main>
</body>
</html>
