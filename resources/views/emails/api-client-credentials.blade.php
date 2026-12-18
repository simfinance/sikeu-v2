
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kredensial API Client</title>
</head>
<body style="margin:0; padding:24px; background:#f3f4f6; font-family:Arial,sans-serif; color:#1f2937;">

    <div style="max-width:640px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden;">

        <div style="background:#0f766e; padding:24px; color:#ffffff;">
            <h1 style="margin:0; font-size:22px;">
                Kredensial API Client
            </h1>
            <p style="margin:8px 0 0; font-size:14px;">
                Informasi akses integrasi sistem
            </p>
        </div>

        <div style="padding:24px;">
            <p>Yth. Administrator {{ $clientName }},</p>

            <p>
                Kredensial berikut telah dibuat secara otomatis
                untuk kebutuhan integrasi API.
            </p>

            <p style="margin-bottom:6px; color:#6b7280; font-size:13px;">
                Nama Client
            </p>
            <p style="margin-top:0; font-weight:bold;">
                {{ $clientName }}
            </p>

            <p style="margin-bottom:6px; color:#6b7280; font-size:13px;">
                Client ID
            </p>
            <div style="padding:12px; background:#f3f4f6; border:1px solid #e5e7eb; border-radius:6px; overflow-wrap:anywhere;">
                <code>{{ $clientId }}</code>
            </div>

            <p style="margin-bottom:6px; color:#6b7280; font-size:13px;">
                Client Key
            </p>
            <div style="padding:12px; background:#f3f4f6; border:1px solid #e5e7eb; border-radius:6px; overflow-wrap:anywhere;">
                <code>{{ $clientKey }}</code>
            </div>

            <div style="margin-top:24px; padding:16px; background:#fff7ed; border-left:4px solid #ea580c;">
                <strong style="color:#9a3412;">
                    Penting: Jaga Kerahasiaan Kredensial
                </strong>

                <ul style="padding-left:20px; line-height:1.7; font-size:14px;">
                    <li>Simpan Client ID dan Client Key secara aman.</li>
                    <li>Jangan membagikan kredensial kepada pihak yang tidak berwenang.</li>
                    <li>Jangan menyimpan Client Key di repository publik atau log aplikasi.</li>
                    <li>Gunakan Client Key hanya untuk kebutuhan signature HMAC-SHA256.</li>
                    <li>Jika kredensial diduga bocor, segera hubungi administrator sistem untuk menonaktifkan client dan melakukan rotasi key.</li>
                </ul>
            </div>

            <p style="margin-top:24px; font-size:14px; line-height:1.7;">
                Mohon batasi akses terhadap email ini hanya kepada personel
                yang berwenang menangani integrasi sistem.
            </p>

            
            <p style="font-size:14px;">
                Salam,<br>
                <strong>Sistem {{ config('app.name') }}</strong>
            </p>

        </div>

        <div style="padding:16px 24px; background:#f9fafb; color:#6b7280; font-size:12px;">
            Email ini dibuat secara otomatis oleh sistem. Mohon jangan
            meneruskan pesan ini kepada pihak yang tidak berkepentingan.
        </div>

    </div>

</body>
</html>
