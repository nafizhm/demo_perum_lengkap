<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pengaturan\HakAksesController;
use App\Models\Customer;
use App\Models\MarketingOffline;
use App\Models\LokasiKavling;
use App\Models\SPPR;
use App\Traits\LogAktivitasTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class SPPRController extends Controller
{
    use LogAktivitasTrait;

    public function index(Request $request)
    {
        $permissions = HakAksesController::getUserPermissions();

        if ($request->ajax()) {
            $data = SPPR::with(['customer.lokasi', 'booking.lokasi', 'marketing', 'pemberkasan'])->orderBy('id', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('customer_nama', function ($row) {
                    return $row->nama;
                })
                ->addColumn('customer_lokasi', function ($row) {
                    $location = $row->customer?->lokasi?->nama_kavling ?? $row->booking?->lokasi?->nama_kavling;
                    $unit = trim(($row->blok ?? '').' - '.($row->no ?? ''), ' -');
                    return implode(' · ', array_filter([$location, $unit])) ?: '-';
                })
                ->addColumn('status_spr', fn ($row) => $row->pemberkasan?->tanggal_penyerahan ? 'Proses Bank' : 'Pemberkasan')
                ->addColumn('um_persen', fn ($row) => '—')
                ->addColumn('dok_persen', fn ($row) => '—')
                ->addColumn('pem_persen', fn ($row) => '—')
                ->addColumn('marketing_nama', fn ($row) => $row->marketing?->nama_marketing ?? '-')
                ->addColumn('total_format', function ($row) {
                    return 'Rp ' . number_format($row->total_yang_harus_dibayar, 0, ',', '.');
                })
                ->addColumn('cicilan_format', function ($row) {
                    return 'Rp ' . number_format($row->cicilan_per_bulan, 0, ',', '.');
                })
                ->addColumn('action', function ($row) use ($permissions) {
                    $cetakUrl = route('sppr.cetak', $row->id);
                    $editUrl = route('sppr.edit', $row->id);
                    $deleteUrl = route('sppr.destroy', $row->id);

                    $btn = '<div class="d-flex justify-content-center">';
                    if ($permissions['edit']) {
                        $btn .= '<a class="btn btn-info btn-sm mx-1" href="' . e($editUrl) . '">Edit</a>';
                    }
                    $btn .= '<a href="' . e($cetakUrl) . '" target="_blank" class="btn btn-dark btn-sm mx-1">Cetak</a>';
                    if ($permissions['hapus']) {
                        $btn .= '<form action="' . e($deleteUrl) . '" method="POST" style="display:inline;">
                        ' . csrf_field() . method_field('DELETE') . '
                        <button type="submit" class="delete-button btn btn-danger btn-sm mx-1">Hapus</button>
                        </form>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.transaksi.sppr.index', compact('permissions'));
    }

    public function create(Request $request)
    {
        $request->validate(['booking_id' => 'nullable|integer|exists:pengajuan_hold,id']);
        $bookingData = null;
        if ($request->filled('booking_id')) {
            $booking = \App\Models\PengajuanHold::with('kavling')->findOrFail($request->booking_id);
            $parts = explode('-', $booking->kavling->kode_kavling ?? '', 2);
            $bookingData = [
                'id_booking' => $booking->id,
                'id_customer' => (int) $booking->stt_reg === 2 ? Customer::where('id_kavling', $booking->id_kavling)
                    ->where('nik', $booking->nik)
                    ->where(fn ($query) => $query->where('stt_arsip', 0)->orWhereNull('stt_arsip'))->value('id') : null,
                'nama' => $booking->nama_lengkap, 'nik' => $booking->nik,
                'alamat' => $booking->alamat_ktp ?: $booking->alamat_domisili,
                'no_telp' => $booking->no_telp, 'pekerjaan' => $booking->pekerjaan,
                'id_marketing' => $booking->id_marketing,
                'id_lokasi' => $booking->id_lokasi,
                'type_luas_tanah' => ($booking->kavling->tipe_bangunan ?? $booking->kavling->luas_bangunan ?? '') . ' / ' . ($booking->kavling->luas_tanah ?? '') . ' M²',
                'tahun_pembangunan' => now()->year,
                'id_rumah' => $booking->kavling->id_rumah_sikumbang ?? '',
                'uang_muka_user' => $booking->dp_kpr ?? $booking->dp_cash_b ?? 0,
                'luas_bangunan' => $booking->kavling->luas_bangunan ?? 0,
                'luas_tanah' => $booking->kavling->luas_tanah ?? 0,
                'blok' => $parts[0], 'no' => $parts[1] ?? '',
                'harga_jual' => $booking->total_harga ?? $booking->kavling->hrg_jual ?? 0,
                'biaya_surat_surat' => $booking->kavling->biaya_surat ?? 0,
                'peningkatan_mutu' => $booking->kavling->peningkatan_mutu ?? 0,
                'jumlah_booking_fee' => $booking->booking_fee ?? 0,
                'nominal_dp' => $booking->dp_kpr ?? $booking->dp_cash_b ?? 0,
                'cicilan_per_bulan' => $booking->cicilan_kpr ?? 0,
                'asumsi_plafon_kpr' => 0,
            ];
        }
        if ($bookingData) {
            $this->ensureSprAvailable($bookingData['id_customer'], $bookingData['id_booking']);
        }
        $customerList = Customer::whereNotIn('id', SPPR::whereNotNull('id_customer')->select('id_customer'))->orderBy('nama_lengkap')->get();
        $lokasiList = LokasiKavling::orderBy('nama_kavling')->get();
        $marketingList = MarketingOffline::orderBy('nama_marketing')->get();
        $bulanRomawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $nextNoSppr = str_pad((SPPR::max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT) . '/SPR-GAR3/' . $bulanRomawi[now()->month] . '/' . now()->year;
        $sppr = null;

        return view('admin.transaksi.sppr.form', compact('customerList', 'lokasiList', 'marketingList', 'nextNoSppr', 'sppr', 'bookingData'));
    }

    public function getCustomerDetail($id)
    {
        try {
            $customer = Customer::with(['lokasi', 'kavling', 'pemasukans', 'marketing'])->findOrFail($id);

            $bookingFee = (int) $customer->pemasukans()
                ->where('id_kategori_transaksi', 1)
                ->sum('nominal');

            $blok = '';
            $no = '';
            if ($customer->kavling) {
                $kode = $customer->kavling->kode_kavling ?? '';
                $parts = explode('-', $kode);
                $blok = $parts[0] ?? $kode;
                $no = $parts[1] ?? '';
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'nama_lengkap' => $customer->nama_lengkap,
                    'alamat' => $customer->alamat_ktp ?? $customer->alamat_domisili ?? '',
                    'nik' => $customer->nik,
                    'no_telp' => $customer->no_telp,
                    'id_marketing' => $customer->id_marketing,
                    'nama_marketing' => $customer->marketing->nama_marketing ?? '',
                    'id_lokasi' => $customer->id_lokasi,
                    'type_luas_tanah' => ($customer->kavling->tipe_bangunan ?? $customer->kavling->luas_bangunan ?? '') . ' / ' . ($customer->kavling->luas_tanah ?? '') . ' M²',
                    'id_rumah' => $customer->kavling->id_rumah_sikumbang ?? '',
                    'luas_bangunan' => $customer->kavling->luas_bangunan ?? 0,
                    'luas_tanah' => $customer->kavling->luas_tanah ?? 0,
                    'blok' => $blok,
                    'no' => $no,
                    'harga_jual' => $customer->hrg_jual ?? 0,
                    'biaya_surat_surat' => $customer->biaya_surat ?? 0,
                    'peningkatan_mutu' => $customer->peningkatan_mutu ?? 0,
                    'jumlah_booking_fee' => $bookingFee,
                    'pekerjaan' => $customer->pekerjaan ?? '',
                    'agama' => $customer->agama ?? '',
                    'sb_um' => $customer->sbum ?? 0,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Data customer tidak ditemukan.'], 404);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_booking' => 'nullable|integer|exists:pengajuan_hold,id',
            'id_customer' => 'required_without:id_booking|nullable|integer|exists:customer,id',
            'no_sppr' => 'nullable',
            'nama' => 'required',
            'alamat' => 'required',
            'nik' => 'nullable|string',
            'no_telp' => 'required',
            'luas_bangunan' => 'required|numeric',
            'luas_tanah' => 'required|numeric',
            'blok' => 'required',
            'no' => 'required',
            'harga_jual' => 'required|numeric',
            'asumsi_plafon_kpr' => 'required|numeric',
            'biaya_surat_surat' => 'required|numeric',
            'peningkatan_mutu' => 'required|numeric',
            'biaya_kelebihan_tanah' => 'nullable|numeric',
            'biaya_sudut' => 'nullable|numeric',
            'biaya_lain_lain' => 'nullable|numeric',
            'jumlah_booking_fee' => 'required|numeric',
            'cicilan_per_bulan' => 'required|numeric',
            'id_marketing' => 'nullable|integer',
            'penandatangan' => 'nullable',
            'keterangan' => 'nullable',
            'agama' => 'nullable',
            'pekerjaan' => 'nullable',
            'promo' => 'nullable',
            'perubahan_posisi' => 'nullable',
            'keterangan_booking' => 'nullable',
            'nominal_dp' => 'nullable|numeric',
            'keterangan_dp' => 'nullable',
            'nominal_biaya_posisi_unit' => 'nullable|numeric',
            'keterangan_posisi_unit' => 'nullable',
            'nominal_biaya_kpr' => 'nullable|numeric',
            'keterangan_kpr' => 'nullable',
            'nominal_blokir_angsuran' => 'nullable|numeric',
            'keterangan_blokir_angsuran' => 'nullable',
            'nominal_biaya_materai' => 'nullable|numeric',
            'keterangan_materai' => 'nullable',
            'nominal_biaya_buka_tabungan' => 'nullable|numeric',
            'keterangan_tabungan' => 'nullable',
            'keterangan_shm' => 'nullable',
            'type_luas_tanah' => 'nullable|string|max:100',
            'id_lokasi' => 'nullable|integer|exists:lokasi_kavling,id',
            'tahun_pembangunan' => 'nullable|integer|min:1900|max:2200',
            'id_rumah' => 'nullable|string|max:100',
            'uang_muka_user' => 'nullable|numeric',
            'sb_um' => 'nullable|numeric',
        ], [
            'id_customer.required' => 'Customer wajib dipilih.',
            'nama.required' => 'Nama wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'no_telp.required' => 'No Telp wajib diisi.',
            'luas_bangunan.required' => 'Luas Bangunan wajib diisi.',
            'luas_tanah.required' => 'Luas Tanah wajib diisi.',
            'blok.required' => 'Blok wajib diisi.',
            'no.required' => 'No wajib diisi.',
            'harga_jual.required' => 'Harga Jual wajib diisi.',
            'asumsi_plafon_kpr.required' => 'Asumsi Plafon KPR wajib diisi.',
            'biaya_surat_surat.required' => 'Biaya Surat-surat wajib diisi.',
            'peningkatan_mutu.required' => 'Peningkatan Mutu wajib diisi.',
            'jumlah_booking_fee.required' => 'Jumlah Booking Fee wajib diisi.',
            'cicilan_per_bulan.required' => 'Cicilan per Bulan wajib diisi.',
        ]);

        DB::transaction(function () use ($request) {
            $this->ensureSprAvailable($request->id_customer, $request->id_booking, lock: true);
            $total = $this->hitungTotal($request);
    
            $sppr = SPPR::create([
                'id_booking' => $request->id_booking,
                'id_customer' => $request->id_customer,
                'no_sppr' => $request->no_sppr,
                'nama' => $request->nama,
                'alamat' => $request->alamat,
                'nik' => $request->nik,
                'no_telp' => $request->no_telp,
                'luas_bangunan' => $request->luas_bangunan,
                'luas_tanah' => $request->luas_tanah,
                'blok' => $request->blok,
                'no' => $request->no,
                'harga_jual' => $request->harga_jual,
                'asumsi_plafon_kpr' => $request->asumsi_plafon_kpr,
                'biaya_surat_surat' => $request->biaya_surat_surat,
                'peningkatan_mutu' => $request->peningkatan_mutu,
                'biaya_kelebihan_tanah' => $request->biaya_kelebihan_tanah,
                'biaya_sudut' => $request->biaya_sudut,
                'biaya_lain_lain' => $request->biaya_lain_lain,
                'total_yang_harus_dibayar' => $total,
                'jumlah_booking_fee' => $request->jumlah_booking_fee,
                'cicilan_per_bulan' => $request->cicilan_per_bulan,
                'id_marketing' => $request->id_marketing,
                'penandatangan' => $request->penandatangan,
                'keterangan' => $request->keterangan,
                'agama' => $request->agama,
                'pekerjaan' => $request->pekerjaan,
                'promo' => $request->promo,
                'perubahan_posisi' => $request->perubahan_posisi,
                'keterangan_booking' => $request->keterangan_booking,
                'nominal_dp' => $request->nominal_dp,
                'keterangan_dp' => $request->keterangan_dp,
                'nominal_biaya_posisi_unit' => $request->nominal_biaya_posisi_unit,
                'keterangan_posisi_unit' => $request->keterangan_posisi_unit,
                'nominal_biaya_kpr' => $request->nominal_biaya_kpr,
                'keterangan_kpr' => $request->keterangan_kpr,
                'nominal_blokir_angsuran' => $request->nominal_blokir_angsuran,
                'keterangan_blokir_angsuran' => $request->keterangan_blokir_angsuran,
                'nominal_biaya_materai' => $request->nominal_biaya_materai,
                'keterangan_materai' => $request->keterangan_materai,
                'nominal_biaya_buka_tabungan' => $request->nominal_biaya_buka_tabungan,
                'keterangan_tabungan' => $request->keterangan_tabungan,
                'keterangan_shm' => $request->keterangan_shm,
                'type_luas_tanah' => $request->type_luas_tanah,
                'id_lokasi' => $request->id_lokasi,
                'tahun_pembangunan' => $request->tahun_pembangunan,
                'id_rumah' => $request->id_rumah,
                'uang_muka_user' => $request->uang_muka_user,
                'sb_um' => $request->sb_um,
            ]);
    
            $this->logCreate('SPPR', $sppr->id);
        });

        return response()->json(['status' => 'success']);
    }

    public function edit($id)
    {
        $sppr = SPPR::with('customer')->findOrFail($id);
        $customerList = Customer::orderBy('nama_lengkap')->get();
        $lokasiList = LokasiKavling::orderBy('nama_kavling')->get();
        $marketingList = MarketingOffline::orderBy('nama_marketing')->get();
        $nextNoSppr = $sppr->no_sppr;

        return view('admin.transaksi.sppr.form', compact('customerList', 'lokasiList', 'marketingList', 'nextNoSppr', 'sppr'));
    }

    public function update(Request $request, $id)
    {
        $sppr = SPPR::findOrFail($id);

        $request->validate([
            'id_customer' => ($sppr->id_booking ? 'nullable' : 'required').'|integer|exists:customer,id',
            'no_sppr' => 'nullable',
            'nama' => 'required',
            'alamat' => 'required',
            'nik' => 'nullable|string',
            'no_telp' => 'required',
            'luas_bangunan' => 'required|numeric',
            'luas_tanah' => 'required|numeric',
            'blok' => 'required',
            'no' => 'required',
            'harga_jual' => 'required|numeric',
            'asumsi_plafon_kpr' => 'required|numeric',
            'biaya_surat_surat' => 'required|numeric',
            'peningkatan_mutu' => 'required|numeric',
            'biaya_kelebihan_tanah' => 'nullable|numeric',
            'biaya_sudut' => 'nullable|numeric',
            'biaya_lain_lain' => 'nullable|numeric',
            'jumlah_booking_fee' => 'required|numeric',
            'cicilan_per_bulan' => 'required|numeric',
            'id_marketing' => 'nullable|integer',
            'penandatangan' => 'nullable',
            'keterangan' => 'nullable',
            'agama' => 'nullable',
            'pekerjaan' => 'nullable',
            'promo' => 'nullable',
            'perubahan_posisi' => 'nullable',
            'keterangan_booking' => 'nullable',
            'nominal_dp' => 'nullable|numeric',
            'keterangan_dp' => 'nullable',
            'nominal_biaya_posisi_unit' => 'nullable|numeric',
            'keterangan_posisi_unit' => 'nullable',
            'nominal_biaya_kpr' => 'nullable|numeric',
            'keterangan_kpr' => 'nullable',
            'nominal_blokir_angsuran' => 'nullable|numeric',
            'keterangan_blokir_angsuran' => 'nullable',
            'nominal_biaya_materai' => 'nullable|numeric',
            'keterangan_materai' => 'nullable',
            'nominal_biaya_buka_tabungan' => 'nullable|numeric',
            'keterangan_tabungan' => 'nullable',
            'keterangan_shm' => 'nullable',
            'type_luas_tanah' => 'nullable|string|max:100',
            'id_lokasi' => 'nullable|integer|exists:lokasi_kavling,id',
            'tahun_pembangunan' => 'nullable|integer|min:1900|max:2200',
            'id_rumah' => 'nullable|string|max:100',
            'uang_muka_user' => 'nullable|numeric',
            'sb_um' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($request, $sppr) {
            $this->ensureSprAvailable($request->id_customer, $sppr->id_booking, $sppr->id, lock: true);
            $total = $this->hitungTotal($request);
    
            $sppr->update([
                'id_customer' => $request->id_customer,
                'no_sppr' => $request->no_sppr,
                'nama' => $request->nama,
                'alamat' => $request->alamat,
                'nik' => $request->nik,
                'no_telp' => $request->no_telp,
                'luas_bangunan' => $request->luas_bangunan,
                'luas_tanah' => $request->luas_tanah,
                'blok' => $request->blok,
                'no' => $request->no,
                'harga_jual' => $request->harga_jual,
                'asumsi_plafon_kpr' => $request->asumsi_plafon_kpr,
                'biaya_surat_surat' => $request->biaya_surat_surat,
                'peningkatan_mutu' => $request->peningkatan_mutu,
                'biaya_kelebihan_tanah' => $request->biaya_kelebihan_tanah,
                'biaya_sudut' => $request->biaya_sudut,
                'biaya_lain_lain' => $request->biaya_lain_lain,
                'total_yang_harus_dibayar' => $total,
                'jumlah_booking_fee' => $request->jumlah_booking_fee,
                'cicilan_per_bulan' => $request->cicilan_per_bulan,
                'id_marketing' => $request->id_marketing,
                'penandatangan' => $request->penandatangan,
                'keterangan' => $request->keterangan,
                'agama' => $request->agama,
                'pekerjaan' => $request->pekerjaan,
                'promo' => $request->promo,
                'perubahan_posisi' => $request->perubahan_posisi,
                'keterangan_booking' => $request->keterangan_booking,
                'nominal_dp' => $request->nominal_dp,
                'keterangan_dp' => $request->keterangan_dp,
                'nominal_biaya_posisi_unit' => $request->nominal_biaya_posisi_unit,
                'keterangan_posisi_unit' => $request->keterangan_posisi_unit,
                'nominal_biaya_kpr' => $request->nominal_biaya_kpr,
                'keterangan_kpr' => $request->keterangan_kpr,
                'nominal_blokir_angsuran' => $request->nominal_blokir_angsuran,
                'keterangan_blokir_angsuran' => $request->keterangan_blokir_angsuran,
                'nominal_biaya_materai' => $request->nominal_biaya_materai,
                'keterangan_materai' => $request->keterangan_materai,
                'nominal_biaya_buka_tabungan' => $request->nominal_biaya_buka_tabungan,
                'keterangan_tabungan' => $request->keterangan_tabungan,
                'keterangan_shm' => $request->keterangan_shm,
                'type_luas_tanah' => $request->type_luas_tanah,
                'id_lokasi' => $request->id_lokasi,
                'tahun_pembangunan' => $request->tahun_pembangunan,
                'id_rumah' => $request->id_rumah,
                'uang_muka_user' => $request->uang_muka_user,
                'sb_um' => $request->sb_um,
            ]);
    
            $this->logEdit('SPPR', $sppr->id);
        });

        return response()->json(['status' => 'success']);
    }

    public function destroy($id)
    {
        $sppr = SPPR::findOrFail($id);

        $this->logDelete('SPPR', $sppr->id);
        $sppr->delete();

        return response()->json(['status' => 'success']);
    }


    public function cetak($id)
    {
        $sppr = SPPR::with(['customer.lokasi', 'booking.lokasi'])->findOrFail($id);
        $namaPerumahan = LokasiKavling::find($sppr->id_lokasi)?->nama_kavling
            ?? $sppr->customer?->lokasi?->nama_kavling ?? $sppr->booking?->lokasi?->nama_kavling ?? '-';
        return view('admin.transaksi.sppr.cetak', compact('sppr', 'namaPerumahan'));
    }


    public function word($id)
    {
        $sppr = SPPR::with(['customer.lokasi', 'booking.lokasi'])->findOrFail($id);
        $tanggal = ($sppr->created_at ?? now())->locale('id');
        $bulan = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $template = new TemplateProcessor(resource_path('documents/spr-template.docx'));
        $values = [
            'no_sppr' => $sppr->no_sppr ?: '...../SPR-GAR3/' . $bulan[$tanggal->month] . '/' . $tanggal->year,
            'nama' => $sppr->nama, 'alamat' => $sppr->alamat, 'no_telp' => $sppr->no_telp,
            'perumahan' => LokasiKavling::find($sppr->id_lokasi)?->nama_kavling
                ?? $sppr->customer?->lokasi?->nama_kavling ?? $sppr->booking?->lokasi?->nama_kavling ?? '-',
            'type_luas_tanah' => $sppr->type_luas_tanah ?: $sppr->luas_bangunan . ' / ' . $sppr->luas_tanah . ' M²',
            'blok_no' => trim($sppr->blok . ' / ' . $sppr->no, ' /'),
            'tahun_pembangunan' => $sppr->tahun_pembangunan ?: $tanggal->year,
            'id_rumah' => $sppr->id_rumah ?: '-',
            'harga_jual' => \App\Support\SprMoney::format($sppr->harga_jual),
            'uang_muka_user' => \App\Support\SprMoney::format($sppr->uang_muka_user ?? $sppr->nominal_dp),
            'sb_um' => \App\Support\SprMoney::format($sppr->sb_um),
            'plafon' => \App\Support\SprMoney::format($sppr->asumsi_plafon_kpr),
            'tanggal' => 'Kendari, ' . $tanggal->isoFormat('D MMMM Y'),
            'nama_ttd' => strtoupper($sppr->nama),
        ];
        foreach ($values as $key => $value) {
            $template->setValue($key, htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        }
        $path = $template->save();
        return response()->download($path, 'SPR-' . $sppr->id . '.docx')->deleteFileAfterSend(true);
    }

    private function ensureSprAvailable($customerId, $bookingId = null, $exceptId = null, bool $lock = false): void
    {
        if ($lock) {
            if ($customerId) {
                Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            }
            if ($bookingId) {
                \App\Models\PengajuanHold::whereKey($bookingId)->lockForUpdate()->firstOrFail();
            }
        }
        foreach (['id_customer' => $customerId, 'id_booking' => $bookingId] as $field => $value) {
            if (!$value) {
                continue;
            }
            $query = SPPR::where($field, $value)->when($exceptId, fn ($query) => $query->where('id', '<>', $exceptId));
            if ($query->exists()) {
                throw ValidationException::withMessages([
                    $field => 'Customer ini sudah memiliki SPR. Hapus SPR yang ada terlebih dahulu sebelum membuat SPR baru.',
                ]);
            }
        }
    }

    private function hitungTotal(Request $request)
    {
        return (int) $request->jumlah_booking_fee
            + (int) ($request->nominal_dp ?? 0)
            + (int) ($request->nominal_biaya_posisi_unit ?? 0)
            + (int) ($request->nominal_biaya_kpr ?? 0)
            + (int) ($request->nominal_blokir_angsuran ?? 0)
            + (int) ($request->nominal_biaya_materai ?? 0)
            + (int) ($request->nominal_biaya_buka_tabungan ?? 0)
            + (int) $request->peningkatan_mutu
            + 4000000;
    }
}
