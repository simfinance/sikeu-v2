import $ from 'jquery';
import { toast } from '../core/ui.js';
import { copyText } from '../core/clipboard.js';

// Salin: tombol dengan atribut data-copy berisi teks yang akan disalin.
// Dibaca dengan .attr(), bukan .data(), supaya teks tidak diubah jQuery (misalnya dianggap JSON atau angka).
$(document).on('click', '[data-copy]', async function () {
    const ok = await copyText(String($(this).attr('data-copy') ?? ''));

    toast(
        ok ? 'Tersalin ke clipboard.' : 'Gagal menyalin. Salin manual dari teks yang tampil.',
        ok ? 'success' : 'warning',
        { duration: 2000 },
    );
});

// Penanganan: tandai selesai, buka kembali, atau hanya simpan catatan.
// Setelah berhasil halaman dimuat ulang agar semua tanda status ikut diperbarui; pesan tampil lewat flash dari server.
const $panel = $('#handling');

$panel.on('click', '[data-status-action]', function () {
    const target = $(this).attr('data-set');
    const data = { note: String($('#note').val() ?? '') };

    if (target) {
        data.status = target;
    }

    $panel.find('button').prop('disabled', true);

    $.ajax({ url: String($panel.attr('data-url')), method: 'PATCH', data })
        .done(() => window.location.reload())
        .fail(() => $panel.find('button').prop('disabled', false));
});