<?php
namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pengaturan\HakAksesController;
use App\Models\Wawancara;
use App\Models\WawancaraSp3k;
use App\Models\Notaris;
use App\Traits\LogAktivitasTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

Carbon::setLocale('id');

class AccBankController extends Controller
{
    use LogAktivitasTrait;
    public function index(Request $request)
    {
        $request->attributes->set('permission_route', 'acc-bank.index');
        $permissions = HakAksesController::getUserPermissions();
        $isArchive = (bool) $request->attributes->get('sp3k_archive', false);

        if (! $isArchive) {
            app(AkadController::class)->refreshDeadlineAkad();
        }

        if ($request->ajax()) {
            $data = WawancaraSp3k::with(
                'wawancara.customer',
                'wawancara.customer.lokasi',
                'wawancara.customer.kavling',
                'bankKPR'
            )
                ->when($isArchive, function ($query) {
                    $query->whereIn('status', [1, 2])
                        ->whereHas('wawancara.customer.akadDetail', fn ($akad) => $akad->where('status', 2)->whereHas('akad'));
                }, function ($query) {
                    $query->where('status', 1)
                        ->whereHas('wawancara.customer', fn ($customer) => $customer->where('stt_arsip', 0))
                        ->whereDoesntHave('wawancara.customer.akadDetail', fn ($akad) => $akad->where('status', 2)->whereHas('akad'));
                })
                ->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('lokasi_rumah', function ($row) {
                    $kode = $row->wawancara->customer->kavling->kode_kavling ?? '-';
                    $nama = $row->wawancara->customer->lokasi->nama_kavling ?? '-';
                    return "$kode - $nama";
                })
                ->addColumn('bankKPR', function ($row) {
                    return optional($row->bankKPR)->nama ?? '-';
                })
                ->editColumn('harga_jual', function ($row) {
                    return '
                    <div class="d-flex justify-content-between harga-format w-100">
                        <span>Rp.</span>
                        <span>' . number_format($row->wawancara->customer->kavling->hrg_jual ?? 0, 0, ',', '.') . '</span>
                    </div>';
                })
                ->editColumn('acc_plafon', function ($row) {
                    return '
                    <div class="d-flex justify-content-between harga-format w-100">
                        <span>Rp.</span>
                        <span>' . number_format($row->acc_plafon, 0, ',', '.') . '</span>
                    </div>';
                })
                ->editColumn('tgl_terbit_sp3k', function ($row) {
                    return $row->tgl_terbit_sp3k ? Carbon::parse($row->tgl_terbit_sp3k)->translatedFormat('d F Y') : '-';
                })

                ->editColumn('tgl_expired', function ($row) {
                    return $row->tgl_expired ? Carbon::parse($row->tgl_expired)->translatedFormat('d F Y') : '-';
                })

                ->addColumn('sisa_hari', function ($row) {
                    if ($row->tgl_terbit_sp3k && $row->tgl_expired) {
                        try {
                            $tglExpired = Carbon::parse($row->tgl_expired)->startOfDay();
                            $today      = Carbon::now()->startOfDay();

                            $sisaHari = $today->diffInDays($tglExpired, false);

                            return $sisaHari > 0
                                ? $sisaHari . ' hari'
                                : '<span class="text-danger">Kadaluarsa</span>';
                        } catch (\Exception $e) {
                            return '<span class="text-danger">Tanggal tidak valid</span>';
                        }
                    }

                    return '-';
                })
                ->addColumn('action', function ($row) use ($permissions, $isArchive) {
                    $editUrl   = route('acc-bank.show', $row->id_wawancara);
                    $deleteUrl = route('acc-bank.destroy', $row->id);

                    $btn = '<div class="d-flex justify-content-center">';
                    if ($isArchive) {
                        $btn .= '<a href="' . e($editUrl) . '" class="btn btn-info btn-sm mx-1">Detail</a>';
                        if ($permissions['edit']) {
                            $btn .= '<a href="' . e(route('acc-bank.edit', $row->id)) . '" class="btn btn-primary btn-sm mx-1">Edit SP3K</a>';
                        }
                        return $btn . '</div>';
                    }
                    if ($permissions['edit']) {
                        $btn .= '<a href="' . e($editUrl) . '" class="btn btn-primary btn-sm mx-1">Detail</a>';
                    }

                    if ($permissions['hapus']) {
                        $btn .= '<form action="' . e($deleteUrl) . '" method="POST" style="display:inline;">' . csrf_field() . method_field('DELETE') . '<button type="submit" class="delete-button btn btn-danger btn-sm">Batalkan</button></form>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })

                ->rawColumns(['action', 'harga_jual', 'acc_plafon', 'sisa_hari'])
                ->make(true);
        }

        return view('admin.transaksi.acc_bank.index', compact('permissions', 'isArchive'));
    }

    public function arsip(Request $request)
    {
        abort_unless(\App\Models\HakAkses::where('id_user', auth()->id())
            ->whereIn('id_menu', \App\Models\Menu::where('route_name', 'acc-bank.index')->select('id'))
            ->where('lihat', 1)->exists(), 403);
        $request->attributes->set('sp3k_archive', true);

        return $this->index($request);
    }

    public function edit(Request $request, $id)
    {
        $request->attributes->set('permission_route', 'acc-bank.index');
        abort_unless(HakAksesController::getUserPermissions()['edit'], 403);
        $sp3k = WawancaraSp3k::with(['wawancara.customer.lokasi', 'wawancara.customer.kavling', 'bankKPR'])->findOrFail($id);
        $notarisList = Notaris::orderBy('nama_notaris')->get();
        $isArchive = $sp3k->wawancara?->customer?->akadDetail()->where('status', 2)->whereHas('akad')->exists() ?? false;

        return view('admin.transaksi.acc_bank.edit', compact('sp3k', 'notarisList', 'isArchive'));
    }

    public function show(Request $request, $id)
    {
        $request->attributes->set('permission_route', 'acc-bank.index');
        $permissions = HakAksesController::getUserPermissions();
        $data = Wawancara::with('customer', 'customer.lokasi', 'customer.kavling')->findOrFail($id);

        if ($request->ajax()) {
            $data = WawancaraSp3k::with('wawancara.customer', 'wawancara.customer.lokasi', 'wawancara.customer.kavling', 'wawancara.bankKPR')
                ->where('id_wawancara', $id)->orderBy('id', 'asc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('bankKPR', function ($row) {
                    return optional($row->bankKPR)->nama ?? '-';
                })
                ->editColumn('acc_plafon', function ($row) {
                    return '
                    <div class="d-flex justify-content-between harga-format w-100">
                        <span>Rp.</span>
                        <span>' . number_format($row->acc_plafon, 0, ',', '.') . '</span>
                    </div>';
                })
                ->editColumn('tgl_terbit_sp3k', function ($row) {
                    return $row->tgl_terbit_sp3k ? Carbon::parse($row->tgl_terbit_sp3k)->translatedFormat('d F Y') : '-';
                })

                ->editColumn('tgl_expired', function ($row) {
                    return $row->tgl_expired ? Carbon::parse($row->tgl_expired)->translatedFormat('d F Y') : '-';
                })

                ->addColumn('sisa_hari', function ($row) {
                    if ($row->tgl_terbit_sp3k && $row->tgl_expired) {
                        try {
                            $tglExpired = Carbon::parse($row->tgl_expired)->startOfDay();
                            $today      = Carbon::now()->startOfDay();

                            $sisaHari = $today->diffInDays($tglExpired, false);

                            return $sisaHari > 0
                                ? $sisaHari . ' hari'
                                : '<span class="text-danger">Kadaluarsa</span>';
                        } catch (\Exception $e) {
                            return '<span class="text-danger">Tanggal tidak valid</span>';
                        }
                    }

                    return '-';
                })
                ->rawColumns(['acc_plafon', 'sisa_hari'])
                ->make(true);
        }

        $sp3kRecords = WawancaraSp3k::where('id_wawancara', $id)->orderByDesc('id')->get();
        $isArchive = $data->customer?->akadDetail()->where('status', 2)->whereHas('akad')->exists() ?? false;
        return view('admin.transaksi.acc_bank.detail', compact('data', 'permissions', 'sp3kRecords', 'isArchive'));
    }

    public function update(Request $request, $id)
    {
        $request->attributes->set('permission_route', 'acc-bank.index');
        abort_unless(HakAksesController::getUserPermissions()['edit'], 403);
        $request->merge([
            'angsuran_per_bulan' => str_replace('.', '', (string) $request->input('angsuran_per_bulan')),
            'tenor' => str_replace('.', '', (string) $request->input('tenor')),
        ]);
        if ($request->has('acc_plafon')) {
            $request->merge(['acc_plafon' => str_replace('.', '', (string) $request->input('acc_plafon'))]);
        }
        $values = $request->validate([
            'angsuran_per_bulan' => 'required|integer|min:1',
            'tenor' => 'required|integer|min:1',
            'acc_plafon' => 'sometimes|required|integer|min:1|max:2147483647',
            'no_sp3k' => 'sometimes|required|string|max:255',
            'tgl_terbit_sp3k' => 'sometimes|required|date',
            'id_notaris' => 'sometimes|required|integer|exists:notaris,id',
            'catatan_acc' => 'sometimes|nullable|string',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);
        $sp3k = WawancaraSp3k::findOrFail($id);
        unset($values['lampiran']);
        if (array_key_exists('catatan_acc', $values)) {
            $values['catatan_acc'] = $values['catatan_acc'] ?? '';
        }
        if (isset($values['tgl_terbit_sp3k']) && (! $sp3k->tgl_terbit_sp3k || Carbon::parse($values['tgl_terbit_sp3k'])->toDateString() !== Carbon::parse($sp3k->tgl_terbit_sp3k)->toDateString())) {
            $values['tgl_expired'] = Carbon::parse($values['tgl_terbit_sp3k'])->addDays(90)->toDateString();
        }
        $newPath = null;
        try {
            if ($request->hasFile('lampiran')) {
                File::ensureDirectoryExists(public_path('assets/SP3K'));
                $filename = Str::uuid() . '.' . $request->file('lampiran')->extension();
                $newPath = public_path('assets/SP3K/' . $filename);
                $request->file('lampiran')->move(public_path('assets/SP3K'), $filename);
                $values['lampiran'] = $filename;
            }
            DB::transaction(function () use ($sp3k, $values) {
                $sp3k->update($values);
                $this->logEdit('SP3K', $sp3k->id);
            });
        } catch (\Throwable $exception) {
            if ($newPath) File::delete($newPath);
            throw $exception;
        }

        if ($request->input('_context') === 'arsip') {
            return redirect()->route('acc-bank.arsip')->with('success', 'Data SP3K berhasil diperbarui.');
        }

        return redirect()->route('acc-bank.show', $sp3k->id_wawancara)
            ->with('success', 'Data SP3K berhasil diperbarui.');
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $data = WawancaraSp3k::with('wawancara', 'wawancara.customer')->findOrFail($id);

            $data->wawancara->update([
                'status' => 1,
            ]);

            $data->wawancara->customer->update([
                'id_status_progres' => 7,
            ]);

            $data->delete();

            $this->logDelete('Wawancara ACC BANK', $data->id);

            DB::commit();

            return response()->json([
                'success' => true,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error batalkan SP3K : ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }
}
