import $ from 'jquery';
import { createList } from '../core/list.js';

const $range = $('#range');
const $custom = $('[data-custom-range]');
const $alerts = $('#auth-alerts');

// Isian tanggal hanya tampil jika rentang "Rentang tanggal" dipilih
function syncCustom() {
    $custom.prop('hidden', String($range.val()) !== 'custom');
}

function updateStats(stats) {
    if (!stats) {
        return;
    }

    Object.entries(stats).forEach(([key, value]) => {
        $(`[data-stat-value="${key}"]`).text(Number(value).toLocaleString('id-ID'));
    });
}

// Kartu yang filternya sedang berlaku diberi tanda
function highlight() {
    const event = String($('#event').val());
    const range = String($range.val());

    $('[data-quick]').each(function () {
        const active = $(this).attr('data-event') === event && $(this).attr('data-range') === range;

        $(this).attr('aria-pressed', active ? 'true' : 'false');
    });
}

const list = createList({
    form: '#filter-form',
    list: '#auth-list',
    status: '#list-status',
    onLoaded: (response) => {
        updateStats(response.stats);

        if (typeof response.alerts === 'string') {
            $alerts.html(response.alerts);
        }

        highlight();
        syncCustom();
    },
});

$range.on('change', syncCustom);

syncCustom();
highlight();

// Kartu ringkasan menjadi pintasan filter (hari ini, per jenis kejadian)
$(document).on('click', '[data-quick]', function () {
    list.setFilters({
        q: '',
        from: '',
        to: '',
        event: $(this).attr('data-event') ?? '',
        range: $(this).attr('data-range'),
    });
});

// Klik IP atau username di tabel: filter berdasarkan nilai itu, filter lain tetap
$(document).on('click', '[data-pick]', function () {
    list.setFilters({ q: $(this).attr('data-q') ?? '' });
});

// "Lihat" pada panel Perlu diperhatikan: semua kejadian IP atau username itu dalam 24 jam terakhir.
// Semua jenis kejadian ikut ditampilkan, supaya terlihat apakah ada login berhasil setelah percobaan gagal.
$(document).on('click', '[data-alert-filter]', function () {
    list.setFilters({
        q: $(this).attr('data-q') ?? '',
        event: '',
        range: '24h',
        from: '',
        to: '',
    });
});