<?php

namespace App\Http\Controllers\Material;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\PengajuanBarang;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $start = $now->copy()->startOfMonth()->toDateString();
        $end = $now->copy()->endOfMonth()->toDateString();
        $inventory = Barang::query()->selectRaw('
            COUNT(*) as items,
            COALESCE(SUM(stok * harga_beli), 0) as value,
            COALESCE(SUM(CASE WHEN stok <= stok_minimal THEN 1 ELSE 0 END), 0) as low,
            COALESCE(SUM(CASE WHEN stok <= 0 THEN 1 ELSE 0 END), 0) as empty_count
        ')->first();

        $stats = [
            'items' => (int) $inventory->items,
            'value' => (int) $inventory->value,
            'low' => (int) $inventory->low,
            'empty' => (int) $inventory->empty_count,
            'pending' => PengajuanBarang::where('status', 0)->count(),
            'approved' => PengajuanBarang::where('status', 1)->whereBetween('tanggal', [$start, $end])->count(),
            'incoming' => BarangMasuk::whereBetween('tanggal', [$start, $end])->count(),
            'outgoing' => BarangKeluar::whereBetween('tanggal', [$start, $end])->count(),
        ];
        $lowStock = Barang::with('satuan')->whereColumn('stok', '<=', 'stok_minimal')
            ->orderBy('stok')->orderBy('nama')->paginate(10);

        $chartStart = $now->copy()->startOfMonth()->subMonths(5);
        $series = [];
        foreach (['incoming' => BarangMasuk::class, 'outgoing' => BarangKeluar::class] as $key => $model) {
            $series[$key] = $model::whereBetween('tanggal', [$chartStart->toDateString(), $end])
                ->selectRaw('tanggal, COUNT(*) as total')->groupBy('tanggal')->get()
                ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->format('Y-m'))
                ->map(fn ($rows) => (int) $rows->sum('total'));
        }
        $chart = ['labels' => [], 'incoming' => [], 'outgoing' => []];
        for ($i = 0; $i < 6; $i++) {
            $month = $chartStart->copy()->addMonths($i);
            $chart['labels'][] = $month->locale('id')->translatedFormat('M Y');
            $chart['incoming'][] = $series['incoming']->get($month->format('Y-m'), 0);
            $chart['outgoing'][] = $series['outgoing']->get($month->format('Y-m'), 0);
        }

        return view('admin.material.dashboard.index', [
            'stats' => $stats,
            'lowStock' => $lowStock,
            'chart' => $chart,
            'period' => $now->locale('id')->translatedFormat('F Y'),
        ]);
    }
}
