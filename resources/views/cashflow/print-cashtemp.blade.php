<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Kas Sementara - {{ $data->kode_transaksi }}</title>
    <style>
        @page
        {
            size: A4;
            margin: 10mm;
        }

        body
        {
            width: 100%;
            max-width: 190mm;
            min-height: 145mm;
            margin: 0 auto;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .print-header
        {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.4;
            text-transform: uppercase;
        }

        .print-title
        {
            margin: 24px 0;
            padding: 8px;
            border: 2px solid #111827;
            font-size: 16px;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
        }

        .print-details
        {
            width: 100%;
            border-collapse: collapse;
        }

        .print-details td
        {
            padding: 7px 4px;
            vertical-align: top;
        }

        .print-label
        {
            width: 100px;
        }

        .print-total-amount
        {
            text-align: left;
        }

        .print-signatures
        {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 30px;
            text-align: center;
        }

        .print-signature
        {
            min-height: 110px;
            border-bottom: 1px solid #111827;
        }

        .print-signature-name
        {
            margin-top: 72px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <header class="print-header">
        @if ($data->kode_unit === '002')
            <div>Pesantren Islam Al Irsyad Putri</div>
            <div>Butuh Tengaran Kab Semarang</div>
            <div>Salatiga Telp. (0298) 3405355</div>
        @else
            <div>Pesantren Islam Al Irsyad</div>
            <div>Butuh Tengaran Kab Semarang</div>
            <div>Salatiga Telp. (0298) 321658</div>
        @endif
    </header>

    <h1 class="print-title">Permintaan Kas Sementara</h1>

    <table class="print-details">
        <tbody>
            <tr>
                <td class="print-label">Nomor</td>
                <td>:</td>
                <td>{{ $data->kode_transaksi }}</td>
            </tr>
            <tr>
                <td class="print-label">Tanggal</td>
                <td>:</td>
                <td>{{ $data->tanggal?->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td class="print-label">Customer</td>
                <td>:</td>
                <td>{{ $customer }}</td>
            </tr>
            <tr>
                <td class="print-label">Sebesar</td>
                <td>:</td>
                <td class="print-total-amount">Rp. {{ number_format((float) $data->nominal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="print-label">Terbilang</td>
                <td>:</td>
                <td style="text-transform: capitalize;">{{ $terbilang }}</td>
            </tr>
            <tr>
                <td class="print-label">Keperluan</td>
                <td>:</td>
                <td>{{ $data->keterangan }}</td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td>Tengaran, {{ $tanggalCetak }}</td>
            </tr>
        </tbody>
    </table>

    <section class="print-signatures">
        <div class="print-signature">
            Menyetujui,
        </div>
        <div class="print-signature">
            Mengeluarkan,
            <div class="print-signature-name">{{ $cashier }}</div>
        </div>
        <div class="print-signature">
            Menerima,
            <div class="print-signature-name">{{ $customer }}</div>
        </div>
    </section>

    <script>
        window.onafterprint = window.close;
        window.print();
    </script>
</body>
</html>
