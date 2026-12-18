<?php

namespace App\Support;

/**
 * Teks halaman error untuk user: apa yang terjadi dan apa yang harus dilakukan.
 * Satu sumber untuk halaman HTML (resources/views/errors) dan respons JSON/AJAX.
 */
class ErrorPage
{
    /**
     * @param  array<string, mixed>  $headers  Header dari exception (untuk Retry-After pada 429)
     * @return array{title: string, message: string, hint: string, reload: bool}
     */
    public static function for(int $status, array $headers = []): array
    {
        $page = match ($status) {
            401 => [
                'title'   => 'Anda belum masuk',
                'message' => 'Sesi login tidak ditemukan atau sudah berakhir.',
                'hint'    => 'Silakan masuk kembali menggunakan username dan password Anda.',
                'reload'  => false,
            ],
            403 => [
                'title'   => 'Akses ditolak',
                'message' => 'Akun Anda tidak memiliki akses ke halaman ini.',
                'hint'    => 'Jika Anda merasa seharusnya bisa membuka halaman ini, hubungi administrator dan sebutkan nama halamannya.',
                'reload'  => false,
            ],
            404 => [
                'title'   => 'Halaman tidak ditemukan',
                'message' => 'Alamat yang Anda buka tidak ada atau sudah dipindahkan.',
                'hint'    => 'Periksa kembali alamat yang diketik, atau pilih halaman yang tersedia di menu.',
                'reload'  => false,
            ],
            405 => [
                'title'   => 'Aksi tidak diizinkan',
                'message' => 'Halaman ini tidak dapat dibuka dengan cara tersebut.',
                'hint'    => 'Kembali ke halaman sebelumnya, lalu ulangi dari tombol atau menu yang tersedia.',
                'reload'  => false,
            ],
            419 => [
                'title'   => 'Sesi halaman berakhir',
                'message' => 'Halaman terlalu lama dibuka sehingga sesi keamanannya kedaluwarsa.',
                'hint'    => 'Muat ulang halaman lalu ulangi. Data yang belum tersimpan perlu diisi kembali.',
                'reload'  => true,
            ],
            429 => [
                'title'   => 'Terlalu banyak permintaan',
                'message' => 'Anda mengirim permintaan terlalu sering dalam waktu singkat.',
                'hint'    => 'Tunggu sekitar satu menit, lalu coba lagi.',
                'reload'  => false,
            ],
            503 => [
                'title'   => 'Sistem sedang dalam pemeliharaan',
                'message' => 'Sakti sementara tidak dapat diakses.',
                'hint'    => 'Silakan coba lagi beberapa saat lagi.',
                'reload'  => true,
            ],
            default => $status >= 500
                ? [
                    'title'   => 'Terjadi kesalahan pada sistem',
                    'message' => 'Permintaan Anda belum dapat diproses karena ada masalah di sisi sistem. Ini bukan kesalahan Anda.',
                    'hint'    => 'Coba lagi beberapa saat lagi. Jika masih terjadi, laporkan ke tim IT dan sebutkan kode error jika ada.',
                    'reload'  => true,
                ]
                : [
                    'title'   => 'Permintaan tidak dapat diproses',
                    'message' => 'Sistem tidak dapat memproses permintaan Anda.',
                    'hint'    => 'Kembali ke halaman sebelumnya lalu coba lagi. Jika terus terjadi, hubungi administrator.',
                    'reload'  => false,
                ],
        };

        if ($status === 429) {
            $retryAfter = (int) (array_change_key_case($headers, CASE_LOWER)['retry-after'] ?? 0);

            if ($retryAfter > 0) {
                $page['hint'] = "Tunggu sekitar {$retryAfter} detik, lalu coba lagi.";
            }
        }

        return $page;
    }
}