import $ from 'jquery';

/**
 * Daftar yang dicari, difilter, dan dipaginasi lewat AJAX tanpa mengubah URL.
 *
 * Kontrak halaman:
 * - form (GET) punya atribut data-url ke endpoint data, berisi satu input[type=search], select filter,
 *   opsional input[type=date], dan opsional tombol [data-filter-reset]. Select boleh punya data-default
 *   (nilai awal saat reset).
 * - endpoint membalas JSON: { html, subtitle, status, filtered, page, ...lainnya }.
 * - wadah daftar berisi hasil render dan atribut data-page. Tautan paginasi ada di dalam elemen <nav>.
 *
 * @param {{form: string, list: string, status?: string|null, delay?: number, onLoaded?: ((response: object) => void)|null}} options
 */
export function createList({ form, list, status = null, delay = 300, onLoaded = null }) {
    const $form = $(form);
    const $list = $(list);
    const $status = status ? $(status) : $();
    const $search = $form.find('input[type="search"]').first();
    const $reset = $form.find('[data-filter-reset]');
    const dataUrl = String($form.attr('data-url'));

    let page = Number($list.attr('data-page')) || 1;
    let current = null; // permintaan yang sedang berjalan
    let timer = null; // jeda pengetikan

    // Isian form adalah satu-satunya sumber kebenaran untuk filter
    function filters() {
        const values = {};

        $form.serializeArray().forEach(({ name, value }) => {
            values[name] = String(value).trim();
        });

        return values;
    }

    /** Muat daftar tanpa mengubah URL. Permintaan sebelumnya dibatalkan, jadi hanya hasil terakhir yang tampil. */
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
                page = response.page ?? 1;

                $list.html(response.html);
                $('.page-subtitle').text(response.subtitle);
                $status.text(response.status);
                $reset.prop('hidden', !response.filtered);

                onLoaded?.(response);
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

    /** Terapkan nilai filter (name => value) lalu muat dari halaman 1. */
    function setFilters(values) {
        Object.entries(values).forEach(([name, value]) => {
            $form.find(`[name="${name}"]`).val(value);
        });

        return load(1);
    }

    /** Kembalikan semua isian ke nilai awal (data-default pada select, kosong pada kolom teks dan tanggal). */
    function reset() {
        $form.find('input[type="search"], input[type="text"], input[type="date"]').val('');
        $form.find('select').each(function () {
            const fallback = $(this).find('option').first().val();

            $(this).val($(this).attr('data-default') ?? fallback);
        });

        load(1);
        $search.trigger('focus');
    }

    // Mengetik: tunggu sebentar setelah berhenti
    $search.on('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(1), delay);
    });

    // Pilih filter atau tanggal: langsung berlaku
    $form.find('select, input[type="date"]').on('change', () => load(1));

    // Enter atau tombol Cari: berlaku seketika
    $form.on('submit', (event) => {
        event.preventDefault();
        load(1);
    });

    // Reset (tombol di bilah filter dan tautan di pesan "tidak ada hasil")
    $(document).on('click', '[data-filter-reset]', reset);

    // Paginasi: ambil nomor halaman dari tautan, URL halaman tidak berubah
    $list.on('click', 'nav a[href]', function (event) {
        event.preventDefault();

        const target = Number(new URL(this.href, window.location.href).searchParams.get('page')) || 1;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        load(target);
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });

    return { load, setFilters, reset, page: () => page };
}