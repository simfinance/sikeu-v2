import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('[data-loading-form]');

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button =
                event.submitter ??
                form.querySelector('[data-loading-button]') ??
                form.querySelector('button[type="submit"]');

            if (!button || button.disabled) {
                if (button?.disabled) {
                    event.preventDefault();
                }

                return;
            }

            const loadingText =
                button.dataset.loadingText ?? 'Memproses...';

            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            button.innerHTML = `
                <span class="inline-flex items-center justify-center gap-2">
                    <svg
                        class="h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        ></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                        ></path>
                    </svg>
                    <span>${loadingText}</span>
                </span>
            `;
        });
    });
});

// Hapus token melalui AJAX dengan dialog konfirmasi aplikasi.
$(document).on('click', '[data-token-delete]', async function () {
    const $button = $(this);

    if ($button.prop('disabled')) {
        return;
    }

    const $row = $button.closest('tr');
    const name = String($button.data('name') ?? 'client ini');

    // Kunci tombol sebelum membuka dialog untuk mencegah dialog ganda.
    $button.prop('disabled', true);

    let confirmed = false;

    try {
        confirmed = await confirmDialog({
            title: 'Hapus token?',
            message: `Token milik "${name}" akan dihapus permanen dan tidak dapat digunakan lagi.`,
            confirmText: 'Ya, hapus',
            danger: true,
        });
    } catch {
        $button.prop('disabled', false);
        toast('Dialog konfirmasi tidak dapat dibuka. Silakan coba kembali.', 'error');
        return;
    }

    if (!confirmed) {
        $button.prop('disabled', false);
        return;
    }

    $button.attr('aria-busy', 'true');

    $.ajax({
        url: $button.data('url'),
        method: 'DELETE',
        dataType: 'json',
    })
        .done((response) => {
            // Sinkronkan angka dengan hasil perhitungan terbaru dari server.
            const stats = response.stats ?? {};

            const statElements = {
                total: document.querySelector('[data-token-stat="total"]'),
                active: document.querySelector('[data-token-stat="active"]'),
                inactive: document.querySelector('[data-token-stat="inactive"]'),
                failed: document.querySelector('[data-token-stat="failed"]'),
            };

            Object.entries(statElements).forEach(([key, element]) => {
                if (
                    element &&
                    stats[key] !== undefined &&
                    stats[key] !== null
                ) {
                    element.textContent = Number(stats[key]).toLocaleString('id-ID');
                }
            });

            const listTotal = document.querySelector(
                '[data-token-stat="list-total"]'
            );

            if (listTotal && stats.total !== undefined) {
                listTotal.textContent =
                    `${Number(stats.total).toLocaleString('id-ID')} client terdaftar`;
            }

            $row.fadeOut(150, () => {
                $row.remove();

                const $tbody = $row.closest('tbody');

                if ($tbody.length && $tbody.find('tr').length === 0) {
                    if (Number(stats.total) === 0) {
                        $tbody.append(`
                            <tr>
                                <td colspan="6" class="empty-state">
                                    Belum ada API client. Gunakan formulir di atas untuk membuat kredensial integrasi pertama.
                                </td>
                            </tr>
                        `);
                    } else {
                        // Jika halaman pagination ini menjadi kosong, muat ulang
                        // agar Laravel menampilkan halaman yang masih memiliki data.
                        window.location.reload();
                    }
                }
            });

            toast(response.message ?? 'Token berhasil dihapus.', 'success');
        })
        .fail((xhr) => {
            $button.prop('disabled', false);
            $button.removeAttr('aria-busy');

            const message =
                xhr.responseJSON?.message ??
                'Token gagal dihapus. Silakan coba kembali.';

            toast(message, 'error');
        });
});
