<?php
namespace App\Http\Controllers\Proyek;

use App\Http\Controllers\Controller;
use App\Models\BarangKeluar;
use App\Models\KavlingPeta;
use App\Models\LokasiKavling;
use App\Models\MasterProjectDetail;
use App\Models\SettingProyek;
use Illuminate\Support\Facades\DB;

class SiteplanController extends Controller
{
    public function index()
    {
        $lokasiKavling = LokasiKavling::with([
            'masterSvg',
            'kavlingPeta.settingProyek.masterProject',
            'kavlingPeta.settingProyek.tukang',
        ])->orderBy('urutan', 'asc')->get();

        $legend = [
            ['label' => 'Belum di Setting', 'color' => '#ffffff'],
            ['label' => 'Sudah Disetting', 'color' => '#ffd54f'],
            ['label' => 'Proses', 'color' => '#ff9800'],
            ['label' => 'Selesai', 'color' => '#28a745'],
        ];

        return view('admin.proyek.siteplan.index', compact('lokasiKavling', 'legend'));
    }

    public function show($id)
    {
        $data = KavlingPeta::with(['lokasi', 'settingProyek.masterProject', 'settingProyek.tukang'])->findOrFail($id);
        $monitoringItems = [];

        if ($data->settingProyek) {
            $monitoringItems = $this->buildMonitoringItems($data->settingProyek);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $data,
            'monitoring_items' => $monitoringItems,
        ]);
    }

    public function cetakJPG($id_lokasi)
    {
        return response()->view('admin.siteplan.siteplan_penjualan.jpg', [
            'svgContent' => $this->generateSVG($id_lokasi, '100%', '100%'),
            'filename' => 'siteplan_pembangunan_' . (int) $id_lokasi . '.jpg',
        ])->header('Cache-Control', 'private, no-store');
    }

    private function generateSVG($id_lokasi, $width = 500, $height = 200)
    {
        $svg = DB::table('master_svg')->where('id_lokasi', $id_lokasi)->first();
        if (! $svg) {
            abort(404, "Data master_svg tidak ditemukan");
        }

        ob_start();

        echo $svg->header_xml;
        $header = str_replace(['[[lebar]]', '[[tinggi]]'], [$width, $height], $svg->header_svg);
        echo $header;

        $kavlings = DB::table('kavling_peta as k')
            ->leftJoin('setting_proyek as sp', 'k.id', '=', 'sp.id_kavling')
            ->where('k.id_lokasi', $id_lokasi)
            ->select('k.*', 'sp.status as setting_status')
            ->get();

        foreach ($kavlings as $pt) {
            $warna = $this->getStatusColor($pt->setting_status ?? null);

            $replacements = [$pt->map, $warna, $pt->matrik, $pt->kode_kavling];
            if ($pt->jenis_map === 'polygon') {
                echo str_replace(['[[1]]', '[[2]]', '[[3]]', '[[4]]'], $replacements, $svg->polygon_svg);
            } elseif ($pt->jenis_map === 'path') {
                echo str_replace(['[[1]]', '[[2]]', '[[3]]', '[[4]]'], $replacements, $svg->path_svg);
            }
        }

        echo $svg->footer_svg;

        return ob_get_clean();
    }

    public function cetakPDF($id_lokasi)
    {
        return response()->view('admin.siteplan.pdf', [
            'svgContent' => $this->generateSVG($id_lokasi, '100%', '100%'),
            'filename' => 'siteplan_pembangunan_' . (int) $id_lokasi . '.pdf',
            'format' => 'PDF',
            'pdfMetadata' => [
                'company' => DB::table('konfigurasi')->value('nama_perusahaan') ?? '',
                'location' => LokasiKavling::findOrFail($id_lokasi)->nama_kavling,
                'date' => now()->translatedFormat('d F Y'),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function getStatusColor(?int $status): string
    {
        return match ((int) $status) {
            1 => '#ffd54f',
            2 => '#ff9800',
            3 => '#28a745',
            default => '#ffffff',
        };
    }

    private function buildMonitoringItems(SettingProyek $setting): array
    {
        $rabItems = MasterProjectDetail::where('id_master_project', $setting->id_master_project)
            ->where('tipe', 'material')
            ->orderBy('id')
            ->get();

        $realisasiItems = BarangKeluar::query()
            ->join('barang_keluar_detail as d', 'barang_keluar.id', '=', 'd.id_barang_keluar')
            ->leftJoin('barang as b', 'd.id_barang', '=', 'b.id')
            ->where('barang_keluar.id_kavling', $setting->id_kavling)
            ->selectRaw("d.id_barang, COALESCE(b.nama, 'Barang tidak ditemukan') as nama_barang, SUM(d.jumlah) as total_jumlah")
            ->groupBy('d.id_barang', 'b.nama')
            ->get()
            ->keyBy('id_barang');

        $rows = [];
        $usedBarang = [];

        foreach ($rabItems as $item) {
            $realisasi = $item->id_barang ? $realisasiItems->get($item->id_barang) : null;
            $rows[] = [
                'nama_barang' => $item->nama_item ?? '-',
                'rab' => $this->formatQty($item->qty),
                'realisasi' => $this->formatQty($realisasi->total_jumlah ?? 0),
            ];

            if ($item->id_barang) {
                $usedBarang[] = (string) $item->id_barang;
            }
        }

        foreach ($realisasiItems as $idBarang => $item) {
            if (in_array((string) $idBarang, $usedBarang, true)) {
                continue;
            }

            $rows[] = [
                'nama_barang' => $item->nama_barang ?: '-',
                'rab' => '0',
                'realisasi' => $this->formatQty($item->total_jumlah),
            ];
        }

        return $rows;
    }

    private function formatQty($value): string
    {
        $formatted = number_format((float) $value, 2, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',');
    }
}


