<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ModulController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->forget('active_module');

        return view('admin.modul.index');
    }

    public function pengaturan(Request $request)
    {
        $request->session()->put('active_module', 'pengaturan');

        return view('admin.pengaturan.dashboard');
    }

    public function masterData(Request $request)
    {
        $request->session()->put('active_module', 'master_data');

        return redirect()->route('master-data-dashboard.index');
    }

    public function keuangan(Request $request)
    {
        $request->session()->put('active_module', 'keuangan');

        return redirect()->route('keuangan-dashboard.index');
    }

    public function penjualan(Request $request)
    {
        $request->session()->put('active_module', 'penjualan');

        return redirect()->route('beranda.index');
    }

    public function legalitas(Request $request)
    {
        $request->session()->put('active_module', 'legalitas');

        return view('admin.modul.dashboard', ['title' => 'Modul Legalitas']);
    }

    public function material(Request $request)
    {
        $request->session()->put('active_module', 'material');

        $menu = \App\Models\Menu::where('kategori', 'material')
            ->whereIn('id', \App\Models\HakAkses::where('id_user', auth()->id())->where('lihat', 1)->pluck('id_menu'))
            ->orderBy('urutan')->orderBy('id')->get()
            ->first(fn ($item) => \Illuminate\Support\Facades\Route::has($item->route_name));

        abort_unless($menu, 403, 'Anda belum memiliki akses modul Material.');

        return redirect()->route($menu->route_name);
    }

    public function proyek(Request $request)
    {
        $request->session()->put('active_module', 'proyek');
        $menu = \App\Models\Menu::where('kategori', 'proyek')
            ->whereIn('id', \App\Models\HakAkses::where('id_user', auth()->id())->where('lihat', 1)->pluck('id_menu'))
            ->orderBy('urutan')->orderBy('id')->get()
            ->first(fn ($item) => \Illuminate\Support\Facades\Route::has($item->route_name));
        abort_unless($menu, 403, 'Anda belum memiliki akses modul Proyek.');

        return redirect()->route($menu->route_name);
    }

    public function laporan(Request $request)
    {
        $request->session()->put('active_module', 'laporan');

        return view('admin.modul.dashboard', ['title' => 'Modul Laporan']);
    }
}
