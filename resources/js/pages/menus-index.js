import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

// Aktif atau nonaktif lewat AJAX
$(document).on('click', '[data-menu-toggle]', function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const $row = $button.closest('tr');

    $button.prop('disabled', true);

    $.ajax({ url: $button.data('url'), method: 'PATCH' })
        .done((response) => {
            const active = Boolean(response.is_active);

            $button.attr('aria-checked', active ? 'true' : 'false');
            $row.find('.status-text').text(active ? 'Aktif' : 'Nonaktif');

            // Saat sebuah grup dinonaktifkan, submenunya ikut tersembunyi
            if ($row.is('[data-menu-group]')) {
                $(`tr[data-parent-id="${$row.data('menu-id')}"]`).toggleClass('parent-off', !active);
            }

            toast(response.message, 'success');
        })
        .always(() => $button.prop('disabled', false));
});

// Hapus lewat AJAX, dengan konfirmasi
$(document).on('click', '[data-menu-delete]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const $row = $button.closest('tr');
    const name = String($button.data('name'));

    const confirmed = await confirmDialog({
        title: 'Hapus menu?',
        message: `Menu "${name}" akan dihapus. Menu ini tidak lagi tampil di sidebar dan halamannya tidak dapat dibuka.`,
        confirmText: 'Ya, hapus',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    $button.prop('disabled', true);

    $.ajax({ url: $button.data('url'), method: 'DELETE' })
        .done((response) => {
            $row.fadeOut(150, () => $row.remove());
            toast(response.message, 'success');
        })
        .fail(() => $button.prop('disabled', false));
});