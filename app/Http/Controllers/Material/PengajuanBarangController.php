<?php

namespace App\Http\Controllers\Material;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pengaturan\HakAksesController;
use App\Models\Barang;
use App\Models\PengajuanBarang;
use App\Models\PengajuanBarangDetail;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class PengajuanBarangController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('id');
        $permissions = HakAksesController::getUserPermissions();

        if ($request->ajax()) {
            $data = PengajuanBarang::with('supplier')->withCount(['detail as approved_count' => fn ($query) => $query->whereNotNull('approved_at')])->orderBy('id', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('tanggal', function ($row) {
                    return Carbon::parse($row->tanggal)->translatedFormat('d F Y');
                })
                ->addColumn('supplier', function ($row) {
                    return $row->supplier?->nama ?? '-';
                })
                ->addColumn('jum_item', function ($row) {
                    return number_format((int) $row->jum_item, 0, ',', '.');
                })
                ->addColumn('total_harga', function ($row) {
                    return '<div class="d-flex justify-content-between"><span>Rp.</span><span>' . number_format((int) $row->total_harga, 0, ',', '.') . '</span></div>';
                })
                ->addColumn('status_label', function ($row) {
                    if ((int) $row->status === 1) {
                        return '<span class="badge badge-primary">Disetujui</span>';
                    }

                    return $row->approved_count > 0
                        ? '<span class="badge badge-info">Disetujui Sebagian</span>'
                        : '<span class="badge badge-warning">Pengajuan</span>';
                })
                ->addColumn('action', function ($row) use ($permissions) {
                    $showUrl = route('pengajuan-barang.show', $row->id);
                    $deleteUrl = route('pengajuan-barang.destroy', $row->id);
                    $detailUrl = route('pengajuan-barang.detail', $row->id);

                    $btn = '<div class="d-flex justify-content-center">';
                    $btn .= '<a href="' . e($detailUrl) . '" class="btn btn-info btn-sm mx-1">Detail</a>';
                    if ($permissions['edit'] && !$row->approved_count) {
                        $btn .= '<a href="' . e($showUrl) . '" class="btn btn-primary btn-sm mx-1">Edit</a>';
                    }
                    if ($permissions['hapus'] && !$row->approved_count) {
                        $btn .= '<form action="' . e($deleteUrl) . '" method="POST" style="display:inline;">'
                            . csrf_field()
                            . method_field('DELETE')
                            . '<button type="submit" class="delete-button btn btn-danger btn-sm mx-1">Hapus</button></form>';
                    }
                    $btn .= '</div>';

                    return $btn;
                })
                ->rawColumns(['total_harga', 'status_label', 'action'])
                ->make(true);
        }

        return view('admin.material.gudang.pengajuan_barang.index', compact('permissions'));
    }

    public function create()
    {
        $supplierList = Supplier::orderBy('nama')->get();
        $barangList = Barang::with('satuan')->orderBy('nama')->get();

        return view('admin.material.gudang.pengajuan_barang.create', compact('supplierList', 'barangList'));
    }

    public function show($id)
    {
        $data = PengajuanBarang::findOrFail($id);
        $detailList = PengajuanBarangDetail::where('id_pengajuan', $data->id)->orderBy('id')->get();
        $supplierList = Supplier::orderBy('nama')->get();
        $barangList = Barang::with('satuan')->orderBy('nama')->get();

        return view('admin.material.gudang.pengajuan_barang.show', compact(
            'data',
            'detailList',
            'supplierList',
            'barangList'
        ));
    }

    public function edit($id)
    {
        return redirect()->route('pengajuan-barang.show', $id);
    }

    public function detail($id)
    {
        $data = PengajuanBarang::with(['supplier', 'detail.barang.satuan'])->findOrFail($id);
        $permissions = HakAksesController::getUserPermissions();

        return view('admin.material.gudang.pengajuan_barang.detail', compact('data', 'permissions'));
    }

    public function approve(Request $request, $id)
    {
        $validated = $request->validate([
            'detail_ids' => 'required|array|min:1',
            'detail_ids.*' => 'required|integer|distinct',
        ], ['detail_ids.required' => 'Centang minimal satu barang untuk disetujui.']);

        DB::transaction(function () use ($validated, $id, $request) {
            $data = PengajuanBarang::lockForUpdate()->findOrFail($id);
            $details = $data->detail()->lockForUpdate()->get();
            $selected = $details->whereIn('id', $validated['detail_ids']);
            if ($selected->count() !== count($validated['detail_ids']) || $selected->contains(fn ($detail) => $detail->approved_at !== null)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'detail_ids' => 'Pilihan barang tidak valid atau sudah disetujui. Muat ulang halaman.',
                ]);
            }
            $data->detail()->whereIn('id', $validated['detail_ids'])->update([
                'approved_at' => now(), 'approved_by' => $request->user()->id,
            ]);
            $data->update(['status' => $data->detail()->whereNull('approved_at')->exists() ? 0 : 1]);
        });

        return redirect()->route('pengajuan-barang.detail', $id)->with('success', 'Barang terpilih berhasil disetujui.');
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(), $this->messages());

        DB::beginTransaction();
        try {
            $summary = $this->buildSummary($request);

            $data = PengajuanBarang::create([
                'tanggal' => $request->tanggal,
                'id_supplier' => $request->id_supplier,
                'total_harga' => $summary['total_harga'],
                'jum_item' => $summary['jum_item'],
                'status' => 0,
                'keterangan' => $request->keterangan_pengajuan ?? '',
            ]);

            $this->syncDetail($data, $request);

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PengajuanBarangController@store Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan Pengajuan Barang.'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $data = PengajuanBarang::findOrFail($id);

        $request->validate($this->rules(), $this->messages());

        DB::beginTransaction();
        try {
            $summary = $this->buildSummary($request);

            $data = PengajuanBarang::lockForUpdate()->findOrFail($id);
            if ($data->detail()->whereNotNull('approved_at')->exists()) {
                DB::rollBack();
                return response()->json(['message' => 'Pengajuan yang memiliki barang disetujui tidak dapat diubah.'], 422);
            }
            $data->update([
                'tanggal' => $request->tanggal,
                'id_supplier' => $request->id_supplier,
                'total_harga' => $summary['total_harga'],
                'jum_item' => $summary['jum_item'],
                'keterangan' => $request->keterangan_pengajuan ?? '',
            ]);

            PengajuanBarangDetail::where('id_pengajuan', $data->id)->delete();
            $this->syncDetail($data, $request);

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PengajuanBarangController@update Error: ' . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Gagal memperbarui Pengajuan Barang.'], 500);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $data = PengajuanBarang::lockForUpdate()->findOrFail($id);
            if ($data->detail()->whereNotNull('approved_at')->exists()) {
                DB::rollBack();
                return response()->json(['message' => 'Pengajuan yang memiliki barang disetujui tidak dapat dihapus.'], 422);
            }
            PengajuanBarangDetail::where('id_pengajuan', $data->id)->delete();
            $data->delete();

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PengajuanBarangController@destroy Error: ' . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Gagal menghapus Pengajuan Barang.'], 500);
        }
    }

    private function rules(): array
    {
        return [
            'tanggal' => 'required|date',
            'id_supplier' => 'required|exists:supplier,id',
            'id_barang' => 'required|array|min:1',
            'id_barang.*' => 'required|distinct|exists:barang,id',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => ['required', 'regex:/^[0-9]+(?:\.[0-9]{3})*$/', function ($attribute, $value, $fail) {
                if ((int) str_replace('.', '', $value) < 1) {
                    $fail('Jumlah barang harus lebih dari nol.');
                }
            }],
            'harga_beli' => 'required|array|min:1',
            'harga_beli.*' => ['required', 'regex:/^[0-9]+(?:\.[0-9]{3})*$/'],
            'keterangan_pengajuan' => 'nullable|string',
            'keterangan_detail' => 'nullable|array',
            'keterangan_detail.*' => 'nullable',
        ];
    }

    private function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'id_supplier.required' => 'Supplier wajib dipilih.',
            'id_supplier.exists' => 'Supplier tidak ditemukan.',
            'id_barang.required' => 'Minimal 1 barang harus diisi.',
            'id_barang.*.required' => 'Barang harus dipilih untuk setiap baris.',
            'id_barang.*.distinct' => 'Barang tidak boleh dipilih lebih dari satu kali.',
            'id_barang.*.exists' => 'Barang yang dipilih tidak valid.',
            'jumlah.required' => 'Jumlah harus diisi.',
            'jumlah.*.required' => 'Jumlah harus diisi untuk setiap barang.',
            'harga_beli.required' => 'Harga beli harus diisi.',
            'harga_beli.*.required' => 'Harga beli harus diisi untuk setiap barang.',
        ];
    }

    private function syncDetail(PengajuanBarang $data, Request $request): void
    {
        foreach ($request->id_barang as $index => $idBarang) {
            $jumlah = (int) str_replace('.', '', $request->jumlah[$index]);
            $hargaBeli = (int) str_replace('.', '', $request->harga_beli[$index]);

            PengajuanBarangDetail::create([
                'id_pengajuan' => $data->id,
                'id_barang' => $idBarang,
                'jumlah' => $jumlah,
                'harga_beli' => $hargaBeli,
                'sub_total' => $jumlah * $hargaBeli,
                'keterangan' => $request->keterangan_detail[$index] ?? '',
            ]);
        }
    }

    private function buildSummary(Request $request): array
    {
        $totalHarga = 0;

        foreach ($request->id_barang as $index => $idBarang) {
            $jumlah = (int) str_replace('.', '', $request->jumlah[$index]);
            $hargaBeli = (int) str_replace('.', '', $request->harga_beli[$index]);
            $totalHarga += ($jumlah * $hargaBeli);
        }

        return [
            'total_harga' => $totalHarga,
            'jum_item' => count($request->id_barang),
        ];
    }
}
