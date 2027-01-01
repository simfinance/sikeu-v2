<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>print-cashtemp</title>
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
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Pesantren Islam Al Irsyad Putri</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Butuh Tengaran Kab Semarang</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Salatiga Telp. (0298) 3405355</p>
    @else
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Pesantren Islam Al Irsyad</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Butuh Tengaran Kab Semarang</p>
        <p style="line-height: 8px; font-size: 14px; font-weight: bolder; text-transform: uppercase">Salatiga Telp. (0298) 321658</p>
    @endif

    <div style="margin: 25px 0px; font-weight: bolder; text-transform: uppercase; text-align: center; width: 95%; border: 2px solid; padding: 5px;">
        Permintaan Kas Sementara
    </div>

    <table style="width: 100%; font-size: 14px;">
        <tr>
            <td>Sebesar</td>
            <td>:</td>
            <td>Rp. {{ number_format((float) $data->nominal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top; ">Terbilang</td>
            <td style="vertical-align: top; ">:</td>
            <td style="vertical-align: top; height:90px; width:100%; overflow: hidden; text-transform: capitalize">{{ $terbilang }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Keperluan</td>
            <td style="vertical-align: top;">:</td>
            <td style="vertical-align: top;height:90px; width:100%; overflow: hidden;">{{ $data->keterangan }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;"></td>
            <td style="vertical-align: top;"></td>
            <td style="vertical-align: top;">Tengaran, {{ $tanggalCetak }}</td>
        </tr>
    </table>

    <table style="width: 100mm; margin-top: 15px; font-size: 14px;  border-collapse: separate; border-spacing: 15px 0px;">
        <tr>
            <td style="border-bottom: 1px solid; text-align: center; vertical-align: top; width: 33%">
                Menyetujui,
                <br><br><br><br><br><br>
            </td>
            <td style="margin-left:15px; border-spacing: 10px; border-bottom: 1px solid; text-align: center; vertical-align: top; width: 33%">
                Mengeluarkan,
                <br><br><br><br><br><br><br>
                <div style="line-height: 1.5em;height: 1.5em; overflow: hidden; font-size: 12px;">{{ $cashier }}</div>
            </td>
            <td style="margin-left:15px; border-spacing: 10px; border-bottom: 1px solid; text-align: center; vertical-align: top; width: 33%">
                Menerima
                <br><br><br><br><br><br><br>
                <div style="line-height: 1.5em;height: 1.5em; overflow: hidden; font-size: 12px;">{{ $customer }}</div>
            </td>
        </tr>
    </table>    <script type="text/javascript">
         window.onafterprint = window.close;
         window.print();
    </script>
</body>
</html>