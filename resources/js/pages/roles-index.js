import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

// Hapus lewat AJAX, dengan konfirmasi
$(document).on('click', '[data-role-delete]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const $row = $button.closest('tr');
    const name = String($button.data('name'));

    const confirmed = await confirmDialog({
        title: 'Hapus role?',
        message: `Role "${name}" akan dihapus. Nama role ini tidak dapat dipakai lagi oleh role baru.`,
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