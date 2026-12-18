import $ from 'jquery';
import { toast } from '../core/ui.js';
import { copyText } from '../core/clipboard.js';

// Salin kode error beserta waktu dan halaman, untuk dikirim ke tim IT.
// Dibaca dengan .attr(), bukan .data(), supaya teks tidak diubah jQuery.
$(document).on('click', '[data-copy]', async function () {
    const ok = await copyText(String($(this).attr('data-copy') ?? ''));

    toast(
        ok ? 'Tersalin ke clipboard.' : 'Gagal menyalin. Salin manual dari teks yang tampil.',
        ok ? 'success' : 'warning',
        { duration: 2000 },
    );
});

// 429: tombol "Muat ulang" menghitung mundur sesuai header Retry-After, lalu aktif sendiri
const $retry = $('[data-retry]').first();
let left = Number($retry.attr('data-retry')) || 0;

if ($retry.length && left > 0) {
    const original = $retry.text().trim();
    let timer = null;

    $retry.attr('aria-disabled', 'true');

    $retry.on('click', (event) => {
        if ($retry.attr('aria-disabled') === 'true') {
            event.preventDefault();
        }
    });

    const tick = () => {
        if (left <= 0) {
            clearInterval(timer);
            $retry.removeAttr('aria-disabled').text(original);

            return;
        }

        $retry.text(`${original} (${left} dtk)`);
        left -= 1;
    };

    tick();
    timer = setInterval(tick, 1000);
}