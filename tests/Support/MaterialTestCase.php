<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

abstract class MaterialTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $tables = [
            'users' => ['username'],
            'menu' => ['id_parent', 'title', 'route_name', 'icon', 'urutan', 'kategori', 'lihat', 'tambah', 'edit', 'hapus'],
            'hak_akses' => ['id_user', 'id_menu', 'beranda', 'lihat', 'tambah', 'edit', 'hapus'],
            'menu_proyek' => ['id_parent', 'title', 'url'],
            'hak_akses_proyek' => ['id_user', 'id_menu', 'lihat', 'tambah', 'edit', 'hapus'],
            'konfigurasi' => ['nama_perusahaan', 'alamat', 'nama_penandatangan_1', 'jabatan_penandatangan_1'],
            'konfigurasi_media' => ['jenis_data', 'stt_aktif', 'nama_file'],
            'satuan' => ['nama_satuan'],
            'supplier' => ['kode', 'nama', 'no_telp', 'alamat', 'keterangan', 'status'],
            'barang' => ['sku', 'nama', 'id_satuan', 'stok_awal', 'stok_minimal', 'stok', 'harga_beli', 'deskripsi'],
            'barang_masuk' => ['id_po', 'id_supplier', 'tanggal', 'nama_penerima', 'total_harga', 'jum_item', 'terbayar', 'status'],
            'barang_masuk_detail' => ['id_masuk', 'id_barang', 'jumlah', 'harga_beli', 'sub_total', 'keterangan'],
            'barang_masuk_lampiran' => ['id_barang_masuk', 'file_name', 'file_original_name', 'file_extension'],
            'barang_masuk_pembayaran' => ['id_barang_masuk', 'tanggal_pembayaran', 'jumlah_bayar', 'keterangan', 'bukti_bayar', 'bukti_bayar_original_name', 'bukti_bayar_extension'],
            'pengajuan_barang' => ['tanggal', 'id_supplier', 'total_harga', 'jum_item', 'status', 'keterangan'],
            'pengajuan_barang_detail' => ['id_pengajuan', 'id_barang', 'jumlah', 'harga_beli', 'sub_total', 'keterangan'],
            'barang_keluar' => ['tanggal', 'id_project', 'id_lokasi', 'id_kavling', 'id_tukang', 'keterangan', 'lampiran'],
            'barang_keluar_detail' => ['id_barang_keluar', 'id_barang', 'id_master_project_pekerjaan', 'jumlah', 'keterangan'],
            'mutasi_stok' => ['tanggal', 'id_barang_masuk', 'id_barang_keluar', 'id_realisasi_bahan', 'id_barang', 'jumlah', 'stok_sisa'],
            'history_barang' => ['tanggal', 'id_barang', 'id_barang_masuk', 'id_barang_keluar', 'id_mutasi_stok', 'tipe', 'masuk', 'keluar', 'stok'],
            'lokasi_kavling' => ['nama_kavling', 'urutan'],
            'kavling_peta' => ['id_lokasi', 'kode_kavling', 'rincian_biaya'],
            'tukang' => ['nama', 'alamat', 'no_telp'],
            'master_project' => ['jenis_proyek', 'jenis_pekerjaan'],
            'master_project_pekerjaan' => ['id_master_project', 'nama_pekerjaan'],
            'master_project_detail' => ['id_master_project', 'id_master_project_pekerjaan', 'tipe', 'id_barang', 'nama_item', 'satuan', 'qty', 'harga_satuan', 'sub_total'],
            'setting_proyek' => ['id_lokasi', 'id_kavling', 'id_master_project', 'id_tukang', 'status'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) {
                    $numeric = str_starts_with($column, 'id_') || in_array($column, [
                        'lihat', 'tambah', 'edit', 'hapus', 'beranda', 'urutan', 'stt_aktif',
                        'stok', 'stok_awal', 'stok_minimal', 'harga_beli', 'jumlah', 'sub_total',
                        'total_harga', 'jum_item', 'terbayar', 'status', 'stok_sisa', 'masuk', 'keluar', 'qty', 'harga_satuan',
                    ]);
                    $numeric ? $table->integer($column)->nullable() : $table->string($column)->nullable();
                }
            });
        }
        DB::table('users')->insert([['id' => 1, 'username' => 'material-test'], ['id' => 2, 'username' => 'no-material']]);
        $legacy = [
            'dashboard',
            'pengajuan-barang.index', 'barang-masuk.index', 'barang-keluar.index',
            'supplier.index', 'satuan.index', 'barang.index', 'tukang.index', 'master-project.index', 'setting-proyek.index',
            'pengeluaran-barang.index', 'pemasukan-barang.index', 'pemakaian-per-unit.index', 'pemakaian-per-proyek.index', 'stok-barang.index',
        ];
        foreach ($legacy as $route) {
            $id = DB::table('menu_proyek')->insertGetId(['url' => $route, 'title' => $route]);
            DB::table('hak_akses_proyek')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1, 'tambah' => 1, 'edit' => 1, 'hapus' => 1]);
        }
        foreach (['Gudang', 'Laporan'] as $title) {
            $id = DB::table('menu_proyek')->insertGetId(['url' => '#', 'title' => $title]);
            DB::table('hak_akses_proyek')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0]);
        }
        (require database_path('migrations/2026_12_01_000001_add_material_module_menus.php'))->up();
        (require database_path('migrations/2026_12_01_000002_add_material_dashboard_menu.php'))->up();
        (require database_path('migrations/2026_12_02_000004_add_pengajuan_item_approval.php'))->up();
        (require database_path('migrations/2026_12_02_000005_link_barang_masuk_to_pengajuan.php'))->up();
        (require database_path('migrations/2026_12_02_000006_create_hutang_supplier.php'))->up();
        DB::table('satuan')->insert(['id' => 1, 'nama_satuan' => 'Sak']);
        DB::table('supplier')->insert(['id' => 1, 'nama' => 'Supplier Test']);
        DB::table('barang')->insert(['id' => 1, 'nama' => 'Semen', 'id_satuan' => 1, 'stok' => 10, 'stok_awal' => 10, 'stok_minimal' => 2, 'harga_beli' => 50000]);
        DB::table('lokasi_kavling')->insert(['id' => 10, 'nama_kavling' => 'Perumahan Test', 'urutan' => 1]);
        DB::table('kavling_peta')->insert(['id' => 20, 'id_lokasi' => 10, 'kode_kavling' => 'A-01']);
        DB::table('master_project')->insert(['id' => 1, 'jenis_proyek' => 'Rumah', 'jenis_pekerjaan' => 'pembangunan_unit']);
        DB::table('master_project_pekerjaan')->insert(['id' => 1, 'id_master_project' => 1, 'nama_pekerjaan' => 'Pondasi']);
        DB::table('tukang')->insert(['id' => 1, 'nama' => 'Tukang Test']);
        $user = new User;
        $user->id = 1;
        $user->username = 'material-test';
        $this->actingAs($user);
    }

}
