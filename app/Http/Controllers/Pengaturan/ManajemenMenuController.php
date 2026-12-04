<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\HakAkses;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManajemenMenuController extends Controller
{
    public const CATEGORIES = [
        'penjualan' => 'Penjualan', 'keuangan' => 'Keuangan', 'proyek' => 'Proyek',
        'master_data' => 'Master Data', 'pengaturan' => 'Pengaturan',
        'legalitas' => 'Legalitas',
        'laporan' => 'Laporan',
        'material' => 'Material',
    ];

    private function access(string $permission): void
    {
        $id = Menu::where('route_name', 'manajemen-menu.index')->value('id');
        abort_unless($id && HakAkses::where('id_user', auth()->id())->where('id_menu', $id)
            ->where('lihat', 1)->where($permission, 1)->exists(), 403);
    }

    public function index()
    {
        $this->access('lihat');
        $menus = Menu::orderBy('urutan')->orderBy('id')->get();
        $rows = collect();
        $visited = [];
        $walk = function ($parent, $depth) use (&$walk, &$rows, &$visited, $menus) {
            foreach ($menus->where('id_parent', $parent) as $menu) {
                if (isset($visited[$menu->id])) { continue; }
                $visited[$menu->id] = true;
                $rows->push(['menu' => $menu, 'depth' => $depth]);
                $walk($menu->id, $depth + 1);
            }
        };
        $walk(0, 0);
        foreach ($menus as $menu) {
            if (! isset($visited[$menu->id])) {
                $visited[$menu->id] = true;
                $rows->push(['menu' => $menu, 'depth' => 0]);
                $walk($menu->id, 1);
            }
        }
        $categories = self::CATEGORIES;
        $canEdit = HakAkses::where('id_user', auth()->id())->where('id_menu', Menu::where('route_name', 'manajemen-menu.index')->value('id'))->where('edit', 1)->exists();
        return view('admin.pengaturan.manajemen_menu.index', compact('menus', 'rows', 'categories', 'canEdit'));
    }

    public function update(Request $request)
    {
        $this->access('edit');
        $data = $request->validate([
            'menus' => ['required', 'array'],
            'menus.*.id_parent' => ['required', 'integer', 'min:0'],
            'menus.*.urutan' => ['required', 'integer', 'min:0', 'max:99999'],
            'menus.*.kategori' => ['required', Rule::in(array_keys(self::CATEGORIES))],
        ]);
        DB::transaction(function () use ($data) {
            $menus = Menu::lockForUpdate()->get()->keyBy('id');
            $parents = $menus->pluck('id_parent', 'id')->all();
            foreach ($data['menus'] as $id => $values) {
                $parent = (int) $values['id_parent'];
                if (! isset($parents[$id]) || ($parent !== 0 && ! isset($parents[$parent]))) {
                    throw ValidationException::withMessages(['menus' => 'Menu atau parent tidak ditemukan. Muat ulang halaman.']);
                }
                $parents[$id] = $parent;
            }
            foreach ($parents as $id => $parent) {
                $seen = [$id => true];
                while ($parent !== 0 && isset($parents[$parent])) {
                    if (isset($seen[$parent])) {
                        throw ValidationException::withMessages(['menus' => 'Parent tidak boleh menunjuk ke diri sendiri atau membentuk hierarki berputar.']);
                    }
                    $seen[$parent] = true;
                    $parent = (int) $parents[$parent];
                }
            }
            foreach ($data['menus'] as $id => $values) {
                $menus[$id]->update($values);
            }
        });
        $allowed = HakAkses::where('id_user', auth()->id())->where('lihat', 1)->pluck('id_menu');
        $request->session()->put('getmenus', Menu::where('id_parent', 0)->whereIn('id', $allowed)
            ->with(['children' => fn ($query) => $query->whereIn('id', $allowed)])
            ->orderBy('urutan')->get());
        return back()->with('success', 'Susunan menu berhasil disimpan.');
    }
}
