<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak cashout</title>
<style type="text/css">
        @page {
            size: A4;
            margin: 15px;
        }

        body {
            width: 100%;
            height: 145mm;
            font-family: Arial, Helvetica, sans-serif;
        }
    </style> 
</head>
<body style="width: 100%; height: 145mm; font-family: Arial, Helvetica, sans-serif;">
    @if($data->kode_unit == '002')
    <div style="width: 75%; float:left">
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Pesantren Islam Al Irsyad Putri</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Butuh Tengaran Kab Semarang</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Salatiga Telp. (0298) 3405355</p>
    </div>
    @else
    <div style="width: 75%; float:left">
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Pesantren Islam Al Irsyad</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Butuh Tengaran Kab Semarang</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Salatiga Telp. (0298) 321658</p>
    </div>
    @endif
    <div style="width: 20%; display: inline;">
        <table>
            <tr>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>Number</td>
                <td>: {{$data->kode_transaksi}} </td>
            </tr>
            <tr>
                <td>Date</td>
                <td>: {{ $data->tanggal?->format('d/m/Y') }} </td>
            </tr>
        </table>
    </div>

    <div style="margin: 10px 0px 25px 0px; font-weight: bolder; text-transform: uppercase; text-align: center; width: 95%; border: 2px solid; padding: 5px;">
        Evidence Of Disbursements Cash
    </div>

    <table style="width: 97%; font-size: 14px;">
        <tr>
            <td style="width: 24%">Given To</td>
            <td style="width: 1%">:</td>
            <td style="width: 75%"> {{ $data->customer }} </td>
        </tr>
        <tr>
            <td style="width: 24%">Amount</td>
            <td style="width: 1%">:</td>
            <td style="width: 75%">Rp. {{ number_format((float) $data->nominal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="width: 24%; vertical-align: top; ">Be Reagarded</td>
            <td style="width: 1%; vertical-align: top; ">:</td>
            <td style="width: 75%; vertical-align: top; height:30px; width:100%; overflow: hidden; text-transform: capitalize">{{ $terbilang }}</td>
        </tr>
        <tr>
            <td style="width: 24%; vertical-align: top;">Description</td>
            <td style="width: 1%; vertical-align: top;">:</td>
            <td style="width: 75%; vertical-align: top;"></td>
        </tr>
    </table>

    <table style="width: 97%; border: 1px solid; font-size: 14px; border-collapse: collapse">
        <tr style="height: 25px;">
            <th style="border: 1px solid; text-align: center; width: 10%;">Proof No.</th>
            <th style="border: 1px solid; text-align: center; width: 10%;">Account</th>
            <th style="border: 1px solid; text-align: center; width: 55%;">Description</th>
            <th style="border: 1px solid; text-align: center; width: 25%;">Amount</th>
        </tr>
        <tr style="height: 25px;">
            <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[0]['no_bukti_1'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[0]['akun_1'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[0]['deskripsi_1'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[0]['nominal_1'] ?? '' }}</td>
        </tr>
        <tr style="height: 25px;">
        <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[1]['no_bukti_2'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[1]['akun_2'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[1]['deskripsi_2'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[1]['nominal_2'] ?? '' }}</td>
        </tr>
        <tr style="height: 25px;">
        <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[2]['no_bukti_3'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[2]['akun_3'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[2]['deskripsi_3'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[2]['nominal_3'] ?? '' }}</td>
        </tr>
        <tr style="height: 25px;">
        <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[3]['no_bukti_4'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[3]['akun_4'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[3]['deskripsi_4'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[3]['nominal_4'] ?? '' }}</td>
        </tr>
        <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[4]['no_bukti_5'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[4]['akun_5'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[4]['deskripsi_5'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[4]['nominal_5'] ?? '' }}</td>
        </tr>
        <td style="border: 1px solid; text-align:center">{{ $data->deskripsi[5]['no_bukti_6'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[5]['akun_6'] ?? '' }}</td>
            <td style="padding-left: 5px; border: 1px solid;">{{ $data->deskripsi[5]['deskripsi_6'] ?? '' }}</td>
            <td style="padding-right: 5px; text-align: right; border: 1px solid;">{{ $data->deskripsi[5]['nominal_6'] ?? '' }}</td>
        </tr>
        <tr style="height: 25px;">
            <td style="border: 1px solid; text-align: center; font-weight: bolder" colspan="3">Total</td>
            <td style="border: 1px solid; text-align: right; font-weight: bolder; padding-right: 5px;">{{ number_format((float) $data->nominal, 0, ',', '.') }}</td>
        </tr>
    </table>
    
    <table style="width: 98%; margin-top: 10px; font-size: 14px;  border-collapse: separate; border-spacing: 15px 0px;">
        <td style="width: 100%; text-align: right">Tengaran, {{ $tanggalCetak }}</td>
    </table>

    <table style="width: 98%; font-size: 14px;  border-collapse: separate; border-spacing: 15px 0px;">
        <tr>
            <td style="text-align: center; vertical-align: top; width: 20%">
                Approved By,
                <br><br><br><br>
                @if($data->kode_unit == '002')
                    <span style="font-size: 12px;"><em>Head of Female Boarding School</em></span>
                @else
                    <span style="font-size: 12px;"><em>Finance Director</em></span>
                @endif
            </td>
            <td style="margin-left:15px; border-spacing: 10px; text-align: center; vertical-align: top; width: 30%">
                Checked By,
                <br><br><br><br>
                <span style="font-size: 12px;"><em>Accounting & Finance Head Division</em></span>
            </td>
            <td style="margin-left:15px; border-spacing: 10px; border-bottom: 1px solid; text-align: center; vertical-align: top; width: 25%">
                Issued By,
                <br><br><br><br>
                <span style="font-size: 12px;">{{ $cashier }}</span>
            </td>
            <td style="margin-left:15px; border-spacing: 10px; border-bottom: 1px solid; text-align: center; vertical-align: top; width: 25%">
                Received By,
                <br><br><br><br>
                <span style="font-size: 12px;">{{ $data->customer }}</span>
            </td>
        </tr>
    </table>    <script type="text/javascript">
         window.onafterprint = window.close;
         window.print();
    </script>
</body>
</html>