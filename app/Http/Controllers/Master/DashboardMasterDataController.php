<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\HakAkses;
use Illuminate\Http\Request;

class DashboardMasterDataController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->put('active_module', 'master_data');

        $models = [
            'lokasi-kavling.index' => \App\Models\LokasiKavling::class,
            'kavling.index' => \App\Models\KavlingPeta::class,
            'perusahaan.index' => \App\Models\Perusahaan::class,
            'bank-transaksi.index' => \App\Models\Bank::class,
            'bank-kpr.index' => \App\Models\BankKPR::class,
            'notaris.index' => \App\Models\Notaris::class,
            'customer.index' => \App\Models\Customer::class,
            'arsip-customer.index' => \App\Models\Customer::class,
            'marketing-offline.index' => \App\Models\MarketingOffline::class,
            'berkas-booking.index' => \App\Models\BerkasBooking::class,
            'jenis-berkas.index' => \App\Models\JenisBerkas::class,
        ];

        $statistics = Menu::where('kategori', 'master_data')
            ->whereIn('id', HakAkses::where('id_user', auth()->id())->where('lihat', 1)->select('id_menu'))
            ->whereIn('route_name', array_keys($models))
            ->orderBy('urutan')->orderBy('id')->get()
            ->map(function ($menu) use ($models) {
                $model = $models[$menu->route_name];
                $query = $model::query();
                if (in_array($menu->route_name, ['customer.index', 'arsip-customer.index'], true)) {
                    $query->where('stt_arsip', $menu->route_name === 'arsip-customer.index' ? 1 : 0);
                }

                return [
                    'title' => $menu->title,
                    'icon' => $menu->icon ?: 'fa-database',
                    'route' => $menu->route_name,
                    'count' => $query->count(),
                ];
            });

        return view('admin.master.dashboard.index', compact('statistics'));
    }
}
