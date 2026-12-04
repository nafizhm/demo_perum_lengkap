<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\ListPenjualan;
use App\Traits\LogAktivitasTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class ListPenjualanController extends Controller
{
    use LogAktivitasTrait;

    public function index(Request $request)
    {
        $permissions = HakAksesController::getUserPermissions();
        $settings = DB::table('siteplan_color_settings')->where('id', 1)->first();
        $stages = DB::table('progres_list_penjualan')->whereNotNull('stage_key')->orderBy('urutan')->get();
        return view('admin.pengaturan.list_penjualan.index', compact('permissions', 'settings', 'stages'));
    }

    public function saveColors(Request $request)
    {
        $menu = \App\Models\Menu::where('route_name', 'list-penjualan.index')->value('id');
        abort_unless($menu && \App\Models\HakAkses::where('id_user', auth()->id())->where('id_menu', $menu)->where('lihat', 1)->where('edit', 1)->exists(), 403);
        $keys = DB::table('progres_list_penjualan')->whereNotNull('stage_key')->pluck('stage_key');
        $rules = [
            'mode' => 'required|in:rinci,simple',
            'ready_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'process_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sold_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
        foreach ($keys as $key) { $rules['colors.'.$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/']; }
        $data = $request->validate($rules);
        DB::transaction(function () use ($data, $keys) {
            DB::table('siteplan_color_settings')->where('id', 1)->update(collect($data)->except('colors')->all());
            foreach ($keys as $key) {
                DB::table('progres_list_penjualan')->where('stage_key', $key)->update(['warna' => $data['colors'][$key]]);
            }
        });
        return back()->with('success', 'Mode dan warna siteplan berhasil disimpan.');
    }
    public function edit($id)
    {
        $list = ListPenjualan::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $list,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'status_progres' => 'required',
            'keterangan' => 'nullable',
            'warna' => 'required',
            'urutan' => 'required',
            'short_name' => 'required',
            'stt_tampil' => 'required',
        ], [
            'status_progres.required' => 'Progres wajib diisi.',
            'warna.required' => 'Warna wajib diisi.',
            'urutan.required' => 'Urutan wajib diisi.',
            'short_name.required' => 'Short Name wajib diisi.',
            'stt_tampil.required' => 'Status Tampil wajib diisi.',
        ]);

        DB::beginTransaction();
        try {
            $db = [
                'status_progres' => $request->status_progres,
                'keterangan' => $request->keterangan ?? '',
                'warna' => $request->warna,
                'urutan' => $request->urutan,
                'short_name' => $request->short_name,
                'stt_tampil' => $request->stt_tampil,
            ];

            $l = ListPenjualan::create($db);
            $this->logCreate('List Penjualan', $l->id);

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());

            return response()->json([
                'status' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $data = ListPenjualan::findOrFail($id);

        $request->validate([
            'status_progres' => 'required',
            'keterangan' => 'nullable',
            'warna' => 'required',
            'urutan' => 'required',
            'short_name' => 'required',
            'stt_tampil' => 'required',
        ], [
            'status_progres.required' => 'Progres wajib diisi.',
            'warna.required' => 'Warna wajib diisi.',
            'urutan.required' => 'Urutan wajib diisi.',
            'short_name.required' => 'Short Name wajib diisi.',
            'stt_tampil.required' => 'Status Tampil wajib diisi.',
        ]);

        DB::beginTransaction();
        try {
            $db = [
                'status_progres' => $request->status_progres,
                'keterangan' => $request->keterangan ?? '',
                'warna' => $request->warna,
                'urutan' => $request->urutan,
                'short_name' => $request->short_name,
                'stt_tampil' => $request->stt_tampil,
            ];

            $data->update($db);
            $this->logEdit('List Penjualan', $data->id);

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());

            return response()->json([
                'status' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        $data = ListPenjualan::findOrFail($id);

        $this->logDelete('List Penjualan', $data->id);
        $data->delete();

        return response()->json(['status' => 'success']);
    }
}
