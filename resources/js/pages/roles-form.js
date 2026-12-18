import $ from 'jquery';

const $form = $('#role-form');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');
const $pages = $('[data-page-toggle]');

// Perbarui status centang grup (penuh, sebagian, kosong) dan semua penghitung
function refresh() {
    $('[data-access-group]').each(function () {
        const $group = $(this);
        const $items = $group.find('[data-page-toggle]');
        const checked = $items.filter(':checked').length;

        $group.find('[data-group-toggle]').prop({
            checked: $items.length > 0 && checked === $items.length,
            indeterminate: checked > 0 && checked < $items.length,
        });
        $group.find('[data-group-count]').text(`${checked}/${$items.length}`);
    });

    $('[data-selected-count]').text($pages.filter(':checked').length);
}

// Centang grup memilih atau mengosongkan semua halaman yang sedang tampil di grup itu
$(document).on('change', '[data-group-toggle]', function () {
    $(this)
        .closest('[data-access-group]')
        .find('[data-access-page]:visible [data-page-toggle]')
        .prop('checked', this.checked);

    refresh();
});

$(document).on('change', '[data-page-toggle]', refresh);

$('[data-select-all]').on('click', () => {
    $('[data-access-page]:visible [data-page-toggle]').prop('checked', true);
    refresh();
});

$('[data-clear-all]').on('click', () => {
    $pages.prop('checked', false);
    refresh();
});

// Cari menu berdasarkan nama atau alamat. Grup tanpa hasil ikut disembunyikan.
$('#access-search').on('input', function () {
    const term = String($(this).val()).trim().toLowerCase();

    $('[data-access-group]').each(function () {
        let shown = 0;

        $(this)
            .find('[data-access-page]')
            .each(function () {
                const match = term === '' || String($(this).data('search') ?? '').includes(term);

                $(this).prop('hidden', !match);

                if (match) {
                    shown++;
                }
            });

        $(this).prop('hidden', shown === 0);
    });

    $('#access-empty').prop('hidden', $('[data-access-group]:not([hidden])').length > 0);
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

refresh();