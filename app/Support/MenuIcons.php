<?php

namespace App\Support;

use Illuminate\Contracts\Support\Htmlable;
use Throwable;

/**
 * Daftar ikon yang bisa dipilih untuk menu (nama Heroicons outline) dan cara menampilkannya.
 * Menambah pilihan ikon cukup dengan menambah nama di NAMES. Lihat daftar lengkap di heroicons.com.
 */
class MenuIcons
{
    public const NAMES = [
        'home', 'squares-2x2', 'cog-6-tooth', 'list-bullet', 'queue-list', 'rectangle-stack',
        'shield-check', 'users', 'user', 'user-group', 'identification', 'key', 'lock-closed',
        'finger-print', 'exclamation-triangle', 'clipboard-document-list', 'clipboard-document-check',
        'document', 'document-text', 'document-chart-bar', 'folder', 'folder-open', 'archive-box',
        'inbox', 'inbox-stack', 'table-cells', 'chart-bar', 'chart-pie', 'presentation-chart-line',
        'calendar', 'calendar-days', 'clock', 'bell', 'envelope', 'chat-bubble-left-right', 'phone',
        'megaphone', 'newspaper', 'map-pin', 'globe-alt', 'building-office', 'building-storefront',
        'shopping-cart', 'shopping-bag', 'credit-card', 'banknotes', 'currency-dollar', 'receipt-percent',
        'tag', 'truck', 'briefcase', 'academic-cap', 'book-open', 'bookmark', 'star', 'heart', 'flag',
        'light-bulb', 'bolt', 'cube', 'puzzle-piece', 'server-stack', 'circle-stack', 'command-line',
        'code-bracket', 'wrench', 'wrench-screwdriver', 'adjustments-horizontal', 'printer', 'photo',
        'camera', 'magnifying-glass', 'funnel', 'arrow-path', 'cloud-arrow-up',
    ];

    /** Render ikon. Nama kosong, tidak valid, atau tidak ditemukan memakai ikon cadangan. */
    public static function render(?string $name, string $class = 'size-5'): Htmlable
    {
        $name = ($name !== null && preg_match('/^[a-z0-9-]+$/', $name)) ? $name : 'squares-2x2';

        try {
            return svg('heroicon-o-'.$name, $class);
        } catch (Throwable) {
            return svg('heroicon-o-squares-2x2', $class);
        }
    }
}