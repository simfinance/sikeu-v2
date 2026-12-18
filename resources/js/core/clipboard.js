import $ from 'jquery';

/**
 * Salin teks ke clipboard. Memakai Clipboard API jika tersedia (hanya di HTTPS atau localhost),
 * dengan cadangan textarea tersembunyi untuk server HTTP di jaringan internal.
 *
 * @param {string} text
 * @returns {Promise<boolean>} true jika berhasil
 */
export async function copyText(text) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);

            return true;
        }
    } catch {
        // lanjut ke cara cadangan
    }

    const $area = $('<textarea>', { readonly: true })
        .css({ position: 'fixed', top: 0, left: 0, opacity: 0 })
        .val(text)
        .appendTo('body');

    $area[0].select();

    let ok = false;

    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    $area.remove();

    return ok;
}