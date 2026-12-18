import $ from 'jquery';

const $form = $('#menu-form');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');

// Isian halaman (induk, route, uri, controller) hanya tampil untuk jenis "Halaman"
function syncType() {
    const type = $('input[name="type"]:checked').val() ?? 'page';

    $('[data-page-only]').prop('hidden', type !== 'page');
}

$('input[name="type"]').on('change', syncType);
syncType();

// Pilih ikon
$('input[name="icon"]').on('change', function () {
    $('#icon-name').text($(this).val() || 'Tanpa ikon');
});

// Cari ikon berdasarkan nama
$('#icon-search').on('input', function () {
    const term = String($(this).val()).trim().toLowerCase();

    $('.icon-option').each(function () {
        const name = String($(this).data('icon-name') ?? '');

        $(this).prop('hidden', term !== '' && !name.includes(term));
    });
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