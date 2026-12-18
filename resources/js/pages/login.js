import $ from 'jquery';

const $form = $('#login-form');
const $password = $('#password');
const $toggle = $('#toggle-password');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');

// Tampilkan atau sembunyikan password
$toggle.on('click', () => {
    const show = $password.attr('type') === 'password';

    $password.attr('type', show ? 'text' : 'password');
    $toggle.attr({
        'aria-pressed': show ? 'true' : 'false',
        'aria-label': show ? 'Sembunyikan password' : 'Tampilkan password',
    });
    $toggle.find('[data-eye]').toggleClass('hidden', show);
    $toggle.find('[data-eye-off]').toggleClass('hidden', !show);
});

// Cegah klik ganda saat form dikirim
$form.on('submit', () => {
    $submit.prop('disabled', true);
    $label.text('Memproses...');
});

// Tombol "kembali" browser memulihkan halaman dari cache dalam keadaan terkunci
$(window).on('pageshow', () => {
    $submit.prop('disabled', false);
    $label.text('Masuk');
});