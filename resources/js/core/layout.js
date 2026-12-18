import $ from 'jquery';

const $body = $('body');

function setSidebar(open) {
    $body.toggleClass('sidebar-open', open);
    $('[data-sidebar-toggle]').attr('aria-expanded', open ? 'true' : 'false');
}

function setUserMenu(open) {
    $('[data-user-menu-panel]').prop('hidden', !open);
    $('[data-user-menu-toggle]').attr('aria-expanded', open ? 'true' : 'false');
}

// Sidebar (layar kecil)
$(document).on('click', '[data-sidebar-toggle]', () => {
    setSidebar(!$body.hasClass('sidebar-open'));
});

$(document).on('click', '[data-sidebar-close]', () => setSidebar(false));

// Menu pengguna
$(document).on('click', '[data-user-menu-toggle]', () => {
    setUserMenu($('[data-user-menu-panel]').prop('hidden'));
});

$(document).on('click', (event) => {
    if (!$(event.target).closest('[data-user-menu]').length) {
        setUserMenu(false);
    }
});

// Esc menutup keduanya dan mengembalikan fokus ke tombol pemicu
$(document).on('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    if ($body.hasClass('sidebar-open')) {
        setSidebar(false);
        $('[data-sidebar-toggle]').filter(':visible').first().trigger('focus');
    }

    if (!$('[data-user-menu-panel]').prop('hidden')) {
        setUserMenu(false);
        $('[data-user-menu-toggle]').trigger('focus');
    }
});

// Jika jendela diperlebar ke ukuran desktop, tutup keadaan sidebar mobile
$(window).on('resize', () => {
    if (window.matchMedia('(min-width: 1024px)').matches) {
        setSidebar(false);
    }
});

// Jam di topbar mengikuti zona waktu aplikasi (APP_TIMEZONE), bukan zona perangkat
const $clock = $('[data-clock]');

if ($clock.length) {
    const options = { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' };
    let formatter;

    try {
        formatter = new Intl.DateTimeFormat('en-GB', { ...options, timeZone: $clock.data('timezone') || undefined });
    } catch {
        formatter = new Intl.DateTimeFormat('en-GB', options); // zona waktu tidak dikenali: pakai zona perangkat
    }

    const tick = () => $clock.text(formatter.format(new Date()));

    tick();
    setInterval(tick, 1000);
}