<?php

/*
|--------------------------------------------------------------------------
| Masa simpan log
|--------------------------------------------------------------------------
| Catatan yang lebih tua dari batas ini dihapus oleh perintah `logs:prune`
| (dijadwalkan harian di routes/console.php). Nilai 0 berarti tidak pernah dihapus.
|
| Perhatian: log_activity adalah jejak audit. Sesuaikan dengan kebijakan organisasi
| sebelum dipakai sungguhan. Penghapusan tidak dapat dibatalkan.
|
| Jika config pernah di-cache: php artisan config:clear
*/

return [
    // log_auth: riwayat login, login gagal, terkunci, logout (berdasarkan created_at)
    'auth_days' => (int) env('LOG_RETENTION_AUTH_DAYS', 90),

    // log_activity: jejak tambah, ubah, hapus data (berdasarkan created_at)
    'activity_days' => (int) env('LOG_RETENTION_ACTIVITY_DAYS', 90),

    // log_error: error aplikasi (berdasarkan last_seen_at, jadi error yang masih terjadi tidak ikut terhapus)
    'error_days' => (int) env('LOG_RETENTION_ERROR_DAYS', 180),
];