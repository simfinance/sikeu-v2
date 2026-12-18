<?php

namespace App\View\Components;

use App\Services\MenuService;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Throwable;

class Sidebar extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public function __construct(MenuService $menus)
    {
        $user = auth()->user();

        if ($user) {
            $this->items = $menus->sidebarFor($user, request()->route()?->getName());
        }
    }

    /**
     * Ikon untuk sebuah menu. Nama berasal dari kolom menus.icon (nama Heroicons outline,
     * misalnya 'cog-6-tooth'). Nama kosong, tidak valid, atau tidak ada akan memakai ikon cadangan.
     */
    public function icon(?string $name, string $class = 'nav-icon'): Htmlable
    {
        $name = ($name !== null && preg_match('/^[a-z0-9-]+$/', $name)) ? $name : 'squares-2x2';

        try {
            return svg('heroicon-o-'.$name, $class);
        } catch (Throwable) {
            return svg('heroicon-o-squares-2x2', $class);
        }
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}