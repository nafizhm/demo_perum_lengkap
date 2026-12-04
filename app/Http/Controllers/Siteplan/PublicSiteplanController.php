<?php

namespace App\Http\Controllers\Siteplan;

use App\Http\Controllers\Controller;
use App\Models\KavlingPeta;
use App\Models\LokasiKavling;
use App\Models\ProgresListPenjualan;
use Illuminate\Http\Request;
use App\Models\PengaturanMedia;
use App\Models\Piutang;
use App\Models\Pemasukan;

class PublicSiteplanController extends Controller
{
    /**
     * Display the public siteplan.
     */
     public function index()
    {
        $lokasiKavling = LokasiKavling::with(['kavlingPeta' => fn ($query) => $query->withBookingState(), 'kavlingPeta.customer.progres', 'kavlingPeta.progres'])
            ->orderBy('urutan', 'asc')
            ->get();

        $colors = new \App\Support\SiteplanColors(request()->query('color_mode'));
        $legend = $colors->legend();

            $bg        = PengaturanMedia::where('jenis_data', 'Background booking')->first();

        return view('public_siteplan.index', compact('lokasiKavling', 'legend', 'bg', 'colors'));
    }

    /**
     * Fetch kavling details for the public popup.
     */
     public function show($id)
    {
        $data = KavlingPeta::withBookingState()->with(['lokasi', 'customer', 'listrikAir'])->findOrFail($id);
        $data->setAttribute('siteplan_status', (new \App\Support\SiteplanColors)->labelFor($data));

        $tagihanList   = $data->customer ? Piutang::where('id_customer', $data->customer->id)->orderBy('id')->get() : collect();
        $pemasukanList = $data->customer ? Pemasukan::with('kategori')->where('id_customer', $data->customer->id)->get() : collect();

        return response()->json([
            'success'         => true,
            'data'            => $data,
            'tagihan'         => $tagihanList,
            'listrik_air' => $data->listrikAir,
            'pemasukan'       => $pemasukanList,
            'total_tagihan'   => $tagihanList->sum('nominal'),
            'total_pemasukan' => $pemasukanList->sum('nominal'),
        ]);
    }
}
