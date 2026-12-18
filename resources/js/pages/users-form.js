import $ from 'jquery';

const $form = $('#user-form');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');
const $password = $('#password');
const $confirm = $('#password_confirmation');
const $show = $('#show-password');

// Tampilkan atau sembunyikan kedua kolom password sekaligus
function setVisible(visible) {
    const type = visible ? 'text' : 'password';

    $password.attr('type', type);
    $confirm.attr('type', type);
    $show.prop('checked', visible);
}

$show.on('change', function () {
    setVisible(this.checked);
});

// Angka acak tanpa bias (rejection sampling), memakai generator acak aman milik browser
function randomInt(max) {
    const limit = Math.floor(0x100000000 / max) * max;
    const buffer = new Uint32Array(1);

    do {
        crypto.getRandomValues(buffer);
    } while (buffer[0] >= limit);

    return buffer[0] % max;
}

// 12 karakter: pasti memuat huruf besar, huruf kecil, dan angka. Karakter yang mirip (0/O, 1/l/I) dihindari.
function randomPassword(length = 12) {
    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const lower = 'abcdefghijkmnpqrstuvwxyz';
    const digits = '23456789';
    const all = upper + lower + digits;
    const pick = (set) => set[randomInt(set.length)];

    const chars = [pick(upper), pick(lower), pick(digits)];

    while (chars.length < length) {
        chars.push(pick(all));
    }

    // Acak urutan (Fisher-Yates) agar tiga karakter pertama tidak selalu huruf besar, kecil, angka
    for (let i = chars.length - 1; i > 0; i--) {
        const j = randomInt(i + 1);

        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return chars.join('');
}

$('[data-generate-password]').on('click', () => {
    const value = randomPassword();

    $password.val(value);
    $confirm.val(value);
    setVisible(true);
    $('#generated-hint').prop('hidden', false);
});

// Cegah klik ganda saat form dikirim
$form.on('submit', () => {
    $submit.prop('disabled', true);
    $label.text('Menyimpan...');
});

// Tombol "kembali" browser memulihkan halaman dari cache dalam keadaan terkunci
$(window).on('pageshow', () => {
    $submit.prop('disabled', false);
    $label.text('Simpan');
});