import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

const $form = $('#filter-form');
const $list = $('#user-list');
const $status = $('#list-status');
const $search = $form.find('[name="q"]');
const $reset = $form.find('[data-filter-reset]');
const dataUrl = String($form.data('url'));

const JEDA_KETIK = 300; // milidetik

let page = Number($list.data('page')) || 1;
let current = null; // permintaan yang sedang berjalan
let timer = null; // jeda pengetikan

// Isian form adalah satu-satunya sumber kebenaran untuk filter
function filters() {
    return {
        q: String($search.val() ?? '').trim(),
        role: $form.find('[name="role"]').val(),
        status: $form.find('[name="status"]').val(),
    };
}

/**
 * Muat daftar tanpa mengubah URL. Permintaan sebelumnya dibatalkan, jadi hanya hasil terakhir yang tampil.
 */
function load(targetPage = 1) {
    clearTimeout(timer);

    current?.abort();

    $list.attr('aria-busy', 'true');

    const request = $.ajax({
        url: dataUrl,
        method: 'GET',
        dataType: 'json',
        data: { ...filters(), page: targetPage },
    });

    current = request;

    request
        .done((response) => {
            // Server dapat mundur ke halaman terakhir jika halaman yang diminta sudah tidak ada
            page = response.page;

            $list.html(response.html);
            $('.page-subtitle').text(response.subtitle);
            $status.text(response.status);
            $reset.prop('hidden', !response.filtered);
        })
        .always(() => {
            // Permintaan yang dibatalkan tidak boleh mematikan status "memuat" milik permintaan penggantinya
            if (current === request) {
                current = null;
                $list.removeAttr('aria-busy');
            }
        });

    return request;
}

// Mengetik: tunggu sebentar setelah berhenti
$search.on('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => load(1), JEDA_KETIK);
});

// Pilih role atau status: langsung berlaku
$form.find('select').on('change', () => load(1));

// Enter atau tombol Cari: berlaku seketika
$form.on('submit', (event) => {
    event.preventDefault();
    load(1);
});

// Reset (tombol di filter bar dan tautan di pesan "tidak ada hasil")
$(document).on('click', '[data-filter-reset]', () => {
    $search.val('');
    $form.find('select').val('');
    load(1);
    $search.trigger('focus');
});

// Paginasi: ambil nomor halaman dari tautan, URL halaman tidak berubah
$list.on('click', 'nav a[href]', function (event) {
    event.preventDefault();

    const target = Number(new URL(this.href, window.location.href).searchParams.get('page')) || 1;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    load(target);
    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
});

// Aktif atau nonaktif lewat AJAX. Menonaktifkan meminta konfirmasi, mengaktifkan tidak.
$(document).on('click', '[data-user-toggle]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const isActive = $button.attr('data-active') === '1';
    const name = String($button.data('name'));

    if (isActive) {
        const confirmed = await confirmDialog({
            title: 'Nonaktifkan user?',
            message: `User "${name}" tidak akan dapat masuk dan sesi login yang sedang berjalan akan diakhiri.`,
            confirmText: 'Ya, nonaktifkan',
            danger: true,
        });

        if (!confirmed) {
            return;
        }
    }

    const $row = $button.closest('tr');

    $button.prop('disabled', true);

    $.ajax({ url: $button.data('url'), method: 'PATCH' })
        .done((response) => {
            const active = Boolean(response.is_active);

            $button.attr('data-active', active ? '1' : '0');
            $button.find('[data-toggle-label]').text(active ? 'Nonaktifkan' : 'Aktifkan');

            $row.toggleClass('row-inactive', !active);
            $row.find('[data-status-badge]')
                .text(active ? 'Aktif' : 'Nonaktif')
                .toggleClass('badge-green', active)
                .toggleClass('badge-gray', !active);

            toast(response.message, 'success');
        })
        .always(() => $button.prop('disabled', false));
});

// Hapus lewat AJAX, dengan konfirmasi. Setelah itu daftar dimuat ulang agar jumlah dan paginasi benar.
$(document).on('click', '[data-user-delete]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const $row = $button.closest('tr');
    const name = String($button.data('name'));

    const confirmed = await confirmDialog({
        title: 'Hapus user?',
        message: `User "${name}" akan dihapus dan tidak dapat masuk lagi. Username dan emailnya tidak dapat dipakai ulang oleh user baru.`,
        confirmText: 'Ya, hapus',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    $button.prop('disabled', true);

    $.ajax({ url: $button.data('url'), method: 'DELETE' })
        .done((response) => {
            toast(response.message, 'success');

            $row.fadeOut(150, () => load(page));
        })
        .fail(() => $button.prop('disabled', false));
});

// Rilis blokir login hanya tersedia untuk Super Admin.
$(document).on('click', '[data-login-unlock]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const name = String($button.data('name'));
    const confirmed = await confirmDialog({
        title: 'Rilis blokir login?',
        message: `Blokir login untuk user "${name}" akan dibuka dan penghitung kesalahan direset.`,
        confirmText: 'Ya, rilis blokir',
    });

    if (!confirmed) {
        return;
    }

    $button.prop('disabled', true);

    $.ajax({
        url: $button.data('url'),
        method: 'PATCH',
    })
        .done((response) => {
            toast(response.message, 'success');
            load(page);
        })
        .fail((xhr) => {
            toast(xhr.responseJSON?.message ?? 'Blokir login gagal dirilis.', 'error');
            $button.prop('disabled', false);
        });
});
