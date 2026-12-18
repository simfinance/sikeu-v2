import $ from 'jquery';
import { confirmDialog } from '../core/ui.js';

// Setelah validasi gagal: gulir dan fokus ke isian pertama yang salah
const $invalid = $('[aria-invalid="true"]').first();

if ($invalid.length) {
    $invalid[0].scrollIntoView({ block: 'center' });
    $invalid.trigger('focus');
}

// Tampilkan atau sembunyikan ketiga kolom password sekaligus
const $fields = $('#current_password, #password, #password_confirmation');

$('#show-password').on('change', function () {
    $fields.attr('type', this.checked ? 'text' : 'password');
});

// Daftar aturan password yang terpenuhi secara langsung.
// Aturan huruf dan angka memakai kelas Unicode yang sama dengan validasi di server (\pL dan \pN).
const checks = {
    length: (value) => value.length >= 8,
    letter: (value) => /\p{L}/u.test(value),
    number: (value) => /\p{N}/u.test(value),
    match: (value, confirmation) => value !== '' && value === confirmation,
};

function refreshRules() {
    const value = String($('#password').val() ?? '');
    const confirmation = String($('#password_confirmation').val() ?? '');

    $('[data-rule]').each(function () {
        const ok = checks[$(this).attr('data-rule')](value, confirmation);

        $(this).attr('data-ok', ok ? 'true' : 'false');
    });
}

$('#password, #password_confirmation').on('input', refreshRules);
refreshRules();

// Cegah klik ganda saat form dikirim
$('form[data-lock]').on('submit', function () {
    const $button = $(this).find('button[type="submit"]');
    const $label = $button.find('[data-label]');

    $label.attr('data-original', $label.text());
    $button.prop('disabled', true);
    $label.text('Menyimpan...');
});

// Tombol "kembali" browser memulihkan halaman dari cache dalam keadaan terkunci
$(window).on('pageshow', () => {
    $('form[data-lock] button[type="submit"]').each(function () {
        const $label = $(this).find('[data-label]');

        if ($label.attr('data-original')) {
            $label.text($label.attr('data-original'));
        }

        $(this).prop('disabled', false);
    });
});

// Keluar dari perangkat lain (AJAX). Setelah berhasil halaman dimuat ulang; pesan tampil lewat flash dari server.
$('[data-end-sessions]').on('click', async function () {
    const $button = $(this);

    const confirmed = await confirmDialog({
        title: 'Keluar dari perangkat lain?',
        message: 'Semua sesi login Anda di perangkat lain akan diakhiri. Sesi di perangkat ini tetap aktif.',
        confirmText: 'Ya, keluarkan',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    $button.prop('disabled', true);

    $.ajax({ url: String($button.attr('data-url')), method: 'DELETE' })
        .done(() => window.location.reload())
        .fail(() => $button.prop('disabled', false));
});