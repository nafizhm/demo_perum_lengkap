<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HakAkses;
use App\Models\Menu;
use App\Models\HutangSupplier;
use App\Models\Piutang;
use Illuminate\Support\Facades\DB;

class DashboardKeuanganController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->put('active_module', 'keuangan');

        $canViewSupplierDebt = HakAkses::where('id_user', $request->user()->id)->where('lihat', 1)
            ->whereIn('id_menu', Menu::whereIn('route_name', ['hutang.index', 'keuangan-dashboard.index'])->select('id'))->exists();
        $supplierDebt = null;
        if ($canViewSupplierDebt) {
            $supplierDebt = HutangSupplier::selectRaw('COALESCE(SUM(nominal), 0) as nominal, COALESCE(SUM(terbayar), 0) as terbayar, COALESCE(SUM(sisa_bayar), 0) as sisa_bayar, SUM(CASE WHEN sisa_bayar > 0 THEN 1 ELSE 0 END) as tagihan_aktif, COUNT(DISTINCT CASE WHEN sisa_bayar > 0 THEN id_supplier END) as supplier_aktif')->first();
        }
        $canViewReceipts = HakAkses::where('id_user', $request->user()->id)->where('lihat', 1)
            ->whereIn('id_menu', Menu::where('route_name', 'barang-masuk.index')->select('id'))->exists();

        $customerReceivables = null;
        $kprRetention = null;
        $canViewReceivables = HakAkses::where('id_user', $request->user()->id)->where('lihat', 1)
            ->whereIn('id_menu', Menu::where('route_name', 'piutang.index')->select('id'))->exists();
        if ($canViewReceivables) {
            $customerReceivables = Piutang::where('id_customer', '>', 0)->selectRaw(
                'COALESCE(SUM(nominal), 0) as nominal, COALESCE(SUM(terbayar), 0) as terbayar, COALESCE(SUM(sisa_bayar), 0) as sisa_bayar, SUM(CASE WHEN sisa_bayar > 0 THEN 1 ELSE 0 END) as tagihan_aktif, COUNT(DISTINCT CASE WHEN sisa_bayar > 0 THEN id_customer END) as customer_aktif'
            )->first();
        }
        $canViewRetention = HakAkses::where('id_user', $request->user()->id)->where('lihat', 1)
            ->whereIn('id_menu', Menu::where('route_name', 'keuangan-retensi.index')->select('id'))->exists();
        if ($canViewRetention) {
            // Match the KPR retention report: only category 4 receipts for existing customers.
            $kprRetention = DB::table('pemasukan_retensi as retention')
                ->join('pemasukan as income', 'income.id', '=', 'retention.id_pemasukan')
                ->join('customer', 'customer.id', '=', 'income.id_customer')
                ->where('income.id_kategori_transaksi', 4)
                ->selectRaw('COALESCE(SUM(retention.nominal), 0) as nominal, COUNT(DISTINCT income.id_customer) as customer_count, COUNT(DISTINCT retention.id_retensi) as jenis_count')->first();
        }

        return view('admin.keuangan.dashboard.index', compact('supplierDebt', 'canViewReceipts', 'customerReceivables', 'kprRetention'));
    }
}
