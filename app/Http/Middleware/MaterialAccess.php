<?php

namespace App\Http\Middleware;

use App\Models\HakAkses;
use App\Models\Menu;
use Closure;
use Illuminate\Http\Request;

class MaterialAccess
{
    public function handle(Request $request, Closure $next)
    {
        $name = $request->route()->getName();
        $base = explode('.', $name)[0];
        $menuRoute = $name === 'laporan.get-units' ? 'pemakaian-per-unit.index' : $base . '.index';
        $menu = Menu::whereIn('kategori', ['material', 'proyek', 'laporan'])->where('route_name', $menuRoute)->first();
        $access = $menu ? HakAkses::where('id_user', $request->user()->id)->where('id_menu', $menu->id)->first() : null;
        abort_unless($access && $access->lihat, 403);

        $permission = match (true) {
            $request->isMethod('DELETE') => 'hapus',
            $request->isMethod('PUT'), $request->isMethod('PATCH'), str_ends_with($name, '.edit'),
                str_ends_with($name, '.payment.store') => 'edit',
            $request->isMethod('POST'), str_ends_with($name, '.create') => 'tambah',
            default => null,
        };
        if ($permission) {
            abort_unless($access->{$permission}, 403);
        }

        $request->attributes->set('permission_route', $menuRoute);
        $request->session()->put('active_module', $menu->kategori);

        return $next($request);
    }
}
