import $ from 'jquery';
import { toast } from '../core/ui.js';
import { createList } from '../core/list.js';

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
    const status = String($('#status').val());
    const range = String($('#range').val());

    $('[data-quick]').each(function () {
        const active = $(this).attr('data-status') === status && ($(this).attr('data-range') ?? '') === range;

        $(this).attr('aria-pressed', active ? 'true' : 'false');
    });
}

const list = createList({
    form: '#filter-form',
    list: '#error-list',
    status: '#list-status',
    onLoaded: (response) => {
        updateStats(response.stats);
        highlight();
    },
});

highlight();

// Kartu ringkasan menjadi pintasan filter
$(document).on('click', '[data-quick]', function () {
    list.setFilters({
        q: '',
        status: $(this).attr('data-status'),
        range: $(this).attr('data-range') ?? '',
        sort: 'recent',
    });
});

// Tandai selesai atau buka kembali dari daftar. Setelah itu daftar dan kartu dimuat ulang.
$(document).on('click', '[data-error-status]', function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    $button.prop('disabled', true);

    $.ajax({
        url: String($button.attr('data-url')),
        method: 'PATCH',
        data: { status: $button.attr('data-set') },
    })
        .done((response) => {
            toast(response.message, 'success');
            list.load(list.page());
        })
        .fail(() => $button.prop('disabled', false));
});