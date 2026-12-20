import $ from 'jquery';

const $form = $('#user-form');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');
const $password = $('#password');
const $confirm = $('#password_confirmation');
const $show = $('#show-password');
const $employeeSearch = $('#employee-search');
const $employeeResults = $('#employee-results');
const $sourceUserId = $('#source_user_id');
let employeeSearchRequest = null;

// Autocomplete pegawai DB_200; identitas hanya diisi setelah memilih hasil.
function clearEmployeeSelection() {
    $sourceUserId.val('');
    $('#name, #username, #email, #phone').val('');
}

function renderEmployeeResults(items) {
    $employeeResults.empty();

    if (!items.length) {
        $employeeResults.append(
            $('<div>', {
                class: 'employee-result-empty',
                text: 'Tidak ada pegawai yang cocok.'
            })
        );
        $employeeResults.prop('hidden', false);

        return;
    }

    items.forEach((employee) => {
        const $option = $('<button>', {
            type: 'button',
            class: 'employee-result',
            role: 'option'
        });

        $('<span>', {
            class: 'employee-result-name',
            text: employee.name || '(Tanpa nama)'
        }).appendTo($option);

        $('<span>', {
            class: 'employee-result-detail',
            text: [employee.username, employee.email, employee.phone]
                .filter(Boolean)
                .join(' · ')
        }).appendTo($option);

        $option.on('click', () => {
            $sourceUserId.val(employee.id);
            $('#name').val(employee.name || '');
            $('#username').val(employee.username || '');
            $('#email').val(employee.email || '');
            $('#phone').val(employee.phone || '');
            $employeeSearch.val(employee.name || employee.username || '');
            $employeeResults.prop('hidden', true).empty();
        });

        $employeeResults.append($option);
    });

    $employeeResults.prop('hidden', false);
}

$employeeSearch.on('input', function () {
    const term = this.value.trim();

    clearEmployeeSelection();

    if (employeeSearchRequest) {
        employeeSearchRequest.abort();
    }

    if (term.length < 2) {
        $employeeResults.prop('hidden', true).empty();

        return;
    }

    employeeSearchRequest = $.getJSON(
        $form.data('employee-search-url'),
        { q: term }
    )
        .done((response) => {
            renderEmployeeResults(response.items || []);
        })
        .fail((xhr, status) => {
            if (status !== 'abort') {
                $employeeResults
                    .empty()
                    .append($('<div>', {
                        class: 'employee-result-empty',
                        text: 'Pencarian pegawai gagal. Periksa koneksi DB_200.'
                    }))
                    .prop('hidden', false);
            }
        });
});

$(document).on('click', (event) => {
    if (!$(event.target).closest('#employee-search, #employee-results').length) {
        $employeeResults.prop('hidden', true);
    }
});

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