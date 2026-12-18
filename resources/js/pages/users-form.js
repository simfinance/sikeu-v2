import $ from 'jquery';

const $form = $('#user-form');
const $submit = $('#submit-btn');
const $label = $submit.find('[data-label]');
const $search = $('#esa-user-search');
const $results = $('#esa-user-results');
const $selected = $('#esa-selected');
const $sourceId = $('#esa_source_id');

let searchRequest = null;
let searchDelay = null;

function renderResults(users) {
    $results.empty();

    if (!users.length) {
        $results
            .append($('<p>', {
                class: 'px-3 py-2 text-sm text-slate-500',
                text: 'Tidak ada user yang cocok.',
            }))
            .removeClass('hidden');

        return;
    }

    users.forEach((user) => {
        const $button = $('<button>', {
            type: 'button',
            class: 'block w-full border-b border-slate-100 px-3 py-2 text-left last:border-0 hover:bg-slate-50',
        });

        $('<span>', {
            class: 'block text-sm font-medium text-slate-800',
            text: user.name || user.username,
        }).appendTo($button);

        $('<span>', {
            class: 'block text-xs text-slate-500',
            text: [user.username, user.email, user.employee_number].filter(Boolean).join(' · '),
        }).appendTo($button);

        $button.on('click', () => {
            $sourceId.val(user.id);
            $search.val(user.name + ' (' + user.username + ')');
            $selected.text(user.name + ' · ' + user.username + ' · ' + user.email);
            $results.addClass('hidden').empty();
        });

        $results.append($button);
    });

    $results.removeClass('hidden');
}

function searchUsers() {
    const term = $search.val().trim();

    $sourceId.val('');
    $selected.text('Belum ada identitas ESA yang dipilih.');

    if (term.length < 2) {
        $results.addClass('hidden').empty();

        return;
    }

    if (searchRequest) {
        searchRequest.abort();
    }

    searchRequest = $.get($form.data('search-url'), { q: term })
        .done((response) => renderResults(response.results || []))
        .fail((xhr, status) => {
            if (status !== 'abort') {
                $results
                    .text('Pencarian user ESA gagal. Periksa koneksi DB_200.')
                    .removeClass('hidden');
            }
        });
}

$search.on('input', () => {
    window.clearTimeout(searchDelay);
    searchDelay = window.setTimeout(searchUsers, 250);
});

$(document).on('click', (event) => {
    if (!$(event.target).closest('#esa-user-search, #esa-user-results').length) {
        $results.addClass('hidden');
    }
});

$form.on('submit', () => {
    if ($search.length && !$sourceId.val()) {
        $search.trigger('focus');
        $results
            .text('Pilih identitas dari hasil pencarian ESA terlebih dahulu.')
            .removeClass('hidden');

        return false;
    }

    $submit.prop('disabled', true);
    $label.text('Menyimpan...');
});

$(window).on('pageshow', () => {
    $submit.prop('disabled', false);
    $label.text('Simpan');
});