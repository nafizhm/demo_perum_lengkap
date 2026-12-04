@php
    $children = $navigationMenus->where('id_parent', $item->id)->reject(fn ($child) => in_array($child->id, $trail));
    $hasRoute = $item->route_name && \Illuminate\Support\Facades\Route::has($item->route_name);
    $current = request()->route()->getName();
    $menuRouteGroup = fn ($name) => \Illuminate\Support\Str::before(
        str_starts_with($name, 'proyek.') ? substr($name, strlen('proyek.')) : $name, '.');
    $activeIds = $navigationMenus->filter(fn ($candidate) => $candidate->route_name &&
        (request()->routeIs($candidate->route_name) ||
        $menuRouteGroup($current) === $menuRouteGroup($candidate->route_name)))->pluck('id')->all();
    $isActive = in_array($item->id, $activeIds);
    foreach ($activeIds as $activeId) {
        $seen = [];
        while ($activeId && ! isset($seen[$activeId])) {
            $seen[$activeId] = true;
            $activeId = $navigationMenus->firstWhere('id', $activeId)?->id_parent;
            if ($activeId == $item->id) { $isActive = true; break; }
        }
    }
    $label = $routeNavigation[$item->route_name][0] ?? $groupNavigation[$item->title][0] ?? $item->title;
@endphp
@if ($hasRoute || $children->isNotEmpty())
    @if ($depth === 0 && session('active_module') === 'keuangan' && $item->route_name === 'pemasukan.index')
        <li class="nav-item" role="separator" style="border-top: 1px solid rgba(255,255,255,.2); margin: 9px 12px;"></li>
    @endif
    @if ($depth === 0 && session('active_module') === 'penjualan' && in_array($item->route_name, ['pengajuan-hold.index', 'pindah-unit.index'], true))
        <li class="nav-item" role="separator" style="border-top: 1px solid rgba(255,255,255,.2); margin: 9px 12px;"></li>
    @endif
    <li class="nav-item {{ $children->isNotEmpty() && $isActive ? 'menu-open' : '' }}">
        <a href="{{ $children->isNotEmpty() ? '#' : route($item->route_name) }}" class="nav-link {{ $isActive ? 'active' : '' }}" style="padding-left: {{ 16 + $depth * 16 }}px;">
            <i class="nav-icon fas {{ $item->icon ?: 'fa-circle' }}" aria-hidden="true"></i>
            <p>{{ $label }} @if ($children->isNotEmpty())<i class="right fas fa-angle-left" aria-hidden="true"></i>@endif</p>
        </a>
        @if ($children->isNotEmpty())
            <ul class="nav nav-treeview">
                @if ($hasRoute)
                    <li class="nav-item"><a class="nav-link" style="padding-left: {{ 32 + $depth * 16 }}px;" href="{{ route($item->route_name) }}"><i class="far fa-circle nav-icon" aria-hidden="true"></i><p>{{ $label }}</p></a></li>
                @endif
                @foreach ($children as $child)
                    @include('admin.partials.menu-item', ['item' => $child, 'depth' => $depth + 1, 'trail' => [...$trail, $item->id]])
                @endforeach
            </ul>
        @endif
    </li>
@endif
