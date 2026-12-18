import $ from 'jquery';
import { createList } from '../core/list.js';

const $range = $('#range');
const $custom = $('[data-custom-range]');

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
        const active = ($(this).attr('data-event') ?? '') === event && $(this).attr('data-range') === range;

        $(this).attr('aria-pressed', active ? 'true' : 'false');
    });
}

const list = createList({
    form: '#filter-form',
    list: '#activity-list',
    status: '#list-status',
    onLoaded: (response) => {
        updateStats(response.stats);
        highlight();
        syncCustom();
    },
});

$range.on('change', syncCustom);

syncCustom();
highlight();

// Kartu ringkasan menjadi pintasan filter (hari ini, per jenis aksi)
$(document).on('click', '[data-quick]', function () {
    list.setFilters({
        q: '',
        type: '',
        from: '',
        to: '',
        event: $(this).attr('data-event') ?? '',
        range: $(this).attr('data-range'),
    });
});