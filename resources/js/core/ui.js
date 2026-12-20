import $ from 'jquery';

const LIFETIME = { success: 4000, info: 5000, warning: 7000, error: 9000 };

function toastRoot() {
    let $root = $('#toast-root');

    if (!$root.length) {
        $root = $('<div>', { id: 'toast-root', class: 'toast-root', 'aria-live': 'polite' }).appendTo('body');
    }

    return $root;
}

/**
 * Notifikasi singkat di pojok kanan atas.
 * Teks disisipkan lewat .text(), jadi aman dari XSS meskipun berasal dari server.
 *
 * @param {string} message
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {{title?: string, hint?: string, code?: string, duration?: number}} options
 */
export function toast(message, type = 'info', options = {}) {
    const kind = LIFETIME[type] ? type : 'info';

    const $toast = $('<div>', {
        class: `toast toast-${kind}`,
        role: kind === 'error' ? 'alert' : 'status',
    });

    const $body = $('<div>', { class: 'toast-body' });

    if (options.title) {
        $body.append($('<p>', { class: 'toast-title' }).text(options.title));
    }

    $body.append($('<p>', { class: 'toast-message' }).text(message));

    if (options.hint) {
        $body.append($('<p>', { class: 'toast-hint' }).text(options.hint));
    }

    if (options.code) {
        $body.append($('<p>', { class: 'toast-code' }).text(`Kode error: ${options.code}`));
    }

    const $close = $('<button>', {
        type: 'button',
        class: 'toast-close',
        'aria-label': 'Tutup notifikasi',
    }).text('\u00d7');

    $toast.append($body, $close).appendTo(toastRoot());

    const dismiss = () => $toast.fadeOut(150, () => $toast.remove());
    const timer = setTimeout(dismiss, options.duration ?? LIFETIME[kind]);

    $close.on('click', () => {
        clearTimeout(timer);
        dismiss();
    });

    return $toast;
}

let dialogSeq = 0;

/**
 * Dialog konfirmasi berbasis <dialog>. Mengembalikan Promise<boolean>.
 * Esc, klik di luar kotak, dan tombol Batal semuanya berarti false.
 *
 * @example
 *   confirmDialog({ title: 'Hapus menu?', message: 'Tidak dapat dibatalkan.', danger: true })
 *       .then((ok) => { if (ok) { ... } });
 */
export function confirmDialog(options = {}) {
    const {
        title = 'Konfirmasi',
        message = '',
        confirmText = 'Ya, lanjutkan',
        cancelText = 'Batal',
        danger = false,
    } = options;

    return new Promise((resolve) => {
        const id = `confirm-${++dialogSeq}`;
        const $dialog = $('<dialog>', {
            class: 'modal',
            'aria-labelledby': `${id}-title`,
            'aria-describedby': `${id}-text`,
        });
        const dialog = $dialog[0];

        // Browser lama tanpa <dialog>: pakai konfirmasi bawaan
        if (typeof dialog.showModal !== 'function') {
            resolve(window.confirm(`${title}\n\n${message}`));

            return;
        }

        const $cancel = $('<button>', { type: 'button', class: 'btn btn-secondary' }).text(cancelText);
        const $ok = $('<button>', {
            type: 'button',
            class: `btn ${danger ? 'btn-danger' : 'btn-primary'}`,
        }).text(confirmText);

        $dialog.append(
            $('<div>', { class: 'modal-body' }).append(
                $('<h2>', { id: `${id}-title`, class: 'modal-title' }).text(title),
                $('<p>', { id: `${id}-text`, class: 'modal-text' }).text(message),
            ),
            $('<div>', { class: 'modal-actions' }).append($cancel, $ok),
        );

        let confirmed = false;

        $ok.on('click', () => {
            confirmed = true;
            dialog.close();
        });
        $cancel.on('click', () => dialog.close());
        $dialog.on('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        $dialog.on('close', () => {
            $dialog.remove();
            resolve(confirmed);
        });

        $dialog.appendTo('body');
        dialog.showModal();
        $cancel.trigger('focus'); // fokus awal ke Batal agar Enter tidak langsung menghapus
    });
}