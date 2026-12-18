<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller sementara untuk halaman yang belum dibuat.
 * Jika halaman aslinya sudah ada, ganti kolom menus.controller dengan controller yang benar.
 */
class PlaceholderController extends Controller
{
    public function index(Request $request): View
    {
        $title = Menu::where('route_name', $request->route()?->getName())->value('name') ?? 'Halaman';

        return view('pages.placeholder', ['title' => $title]);
    }
}