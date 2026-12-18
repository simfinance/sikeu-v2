import $ from 'jquery';
import { toast } from './ui.js';

// CSRF dan header JSON untuk semua request jQuery.
// Server membalas error dalam format seragam: { status, message, hint, error_code }.
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        Accept: 'application/json',
    },
});

/**
 * Penanganan error AJAX untuk seluruh aplikasi.
 * Untuk menangani error sendiri di satu request: $.ajax({ ..., skipGlobalError: true }).
 */
$(document).ajaxError((event, xhr, settings) => {
    if (settings.skipGlobalError || xhr.statusText === 'abort') {
        return;
    }

    const status = xhr.status;
    const body = xhr.responseJSON || {};

    if (status === 401) {
        window.location.assign($('meta[name="login-url"]').attr('content') || '/login');

        return;
    }

    if (status === 0) {
        toast('Tidak dapat terhubung ke server.', 'error', {
            hint: 'Periksa koneksi jaringan Anda, lalu coba lagi.',
        });

        return;
    }

    if (status === 422) {
        const firstErrors = body.errors ? Object.values(body.errors)[0] : null;

        toast(firstErrors ? firstErrors[0] : body.message || 'Data yang dikirim tidak valid.', 'warning');

        return;
    }

    toast(body.message || 'Permintaan tidak dapat diproses.', status >= 500 ? 'error' : 'warning', {
        hint: body.hint,
        code: body.error_code,
    });
});