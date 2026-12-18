<aside id="sidebar" class="sidebar" aria-label="Menu utama">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="sidebar-brand-link">
            <span class="brand-mark">{{ \App\Support\Theme::logo() }}</span>
            <span class="brand-name">{{ config('app.name') }}</span>
        </a>

        <button type="button" class="sidebar-close" data-sidebar-close aria-label="Tutup menu">
            {{ svg('heroicon-o-x-mark', 'size-5') }}
        </button>
    </div>

    <nav class="sidebar-nav">
        {{-- Dashboard adalah route sistem, selalu tampil untuk semua user yang login --}}
        <a href="{{ route('dashboard') }}"
           @class(['nav-link', 'nav-link-active' => request()->routeIs('dashboard')])
           @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            {{ svg('heroicon-o-home', 'nav-icon') }}
            <span>Dashboard</span>
        </a>

        {{-- Menu dinamis dari database, sudah difilter sesuai akses role --}}
        @foreach ($items as $item)
            @if ($item['url'])
                <a href="{{ $item['url'] }}"
                   @class(['nav-link', 'nav-link-active' => $item['is_current']])
                   @if ($item['is_current']) aria-current="page" @endif>
                    {{ $icon($item['icon']) }}
                    <span>{{ $item['name'] }}</span>
                </a>
            @else
                <details class="nav-group" open>
                    <summary class="nav-group-title">
                        {{ $icon($item['icon']) }}
                        <span>{{ $item['name'] }}</span>
                        {{ $icon('chevron-down', 'nav-chevron') }}
                    </summary>

                    <div class="nav-children">
                        @foreach ($item['children'] as $child)
                            <a href="{{ $child['url'] }}"
                               @class(['nav-link', 'nav-link-active' => $child['is_current']])
                               @if ($child['is_current']) aria-current="page" @endif>
                                {{ $icon($child['icon']) }}
                                <span>{{ $child['name'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </details>
            @endif
        @endforeach
    </nav>
</aside>