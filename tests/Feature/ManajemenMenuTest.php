<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManajemenMenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->integer('id_parent')->default(0);
            $table->string('title');
            $table->string('route_name')->nullable();
            $table->integer('urutan')->default(0);
            $table->string('kategori')->default('pengaturan');
            $table->timestamps();
        });
        Schema::create('hak_akses', function (Blueprint $table) {
            $table->id();
            $table->integer('id_user');
            $table->integer('id_menu');
            $table->integer('lihat')->default(1);
            $table->integer('edit')->default(1);
        });
        DB::table('menu')->insert([
            ['id' => 1, 'title' => 'Pengaturan', 'id_parent' => 0, 'route_name' => null],
            ['id' => 2, 'title' => 'Manajemen Menu', 'id_parent' => 1, 'route_name' => 'manajemen-menu.index'],
            ['id' => 3, 'title' => 'Data', 'id_parent' => 0, 'route_name' => null],
        ]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 2]);
        $user = new User;
        $user->id = 1;
        $this->actingAs($user);
    }

    public function test_saves_parent_order_and_category(): void
    {
        $this->put(route('manajemen-menu.update'), ['menus' => [3 => ['id_parent' => 1, 'urutan' => 7, 'kategori' => 'master_data']]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('menu', ['id' => 3, 'id_parent' => 1, 'urutan' => 7, 'kategori' => 'master_data']);
    }

    public function test_rejects_cycles_without_partial_updates(): void
    {
        $this->put(route('manajemen-menu.update'), ['menus' => [
            3 => ['id_parent' => 1, 'urutan' => 7, 'kategori' => 'master_data'],
            1 => ['id_parent' => 2, 'urutan' => 1, 'kategori' => 'pengaturan'],
        ]])->assertSessionHasErrors('menus');
        $this->assertDatabaseHas('menu', ['id' => 3, 'id_parent' => 0]);
    }

    public function test_rejects_unknown_parent_and_category(): void
    {
        $this->put(route('manajemen-menu.update'), ['menus' => [3 => ['id_parent' => 999, 'urutan' => 1, 'kategori' => 'proyek']]])->assertSessionHasErrors('menus');
        $this->put(route('manajemen-menu.update'), ['menus' => [3 => ['id_parent' => 0, 'urutan' => 1, 'kategori' => 'invalid']]])->assertSessionHasErrors('menus.3.kategori');
    }

    public function test_requires_edit_permission(): void
    {
        DB::table('hak_akses')->update(['edit' => 0]);
        $this->put(route('manajemen-menu.update'), ['menus' => [3 => ['id_parent' => 1, 'urutan' => 1, 'kategori' => 'proyek']]])->assertForbidden();
    }

    public function test_module_home_clears_sidebar_and_settings_selection_persists(): void
    {
        Schema::create('konfigurasi', fn (Blueprint $table) => $table->id());
        Schema::create('konfigurasi_media', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_data');
            $table->integer('stt_aktif');
        });
        DB::table('menu')->where('id', 2)->update(['id_parent' => 0]);
        $this->withSession(['active_module' => 'pengaturan'])->get(route('modul.index'))
            ->assertOk()->assertDontSee('main-sidebar', false)
            ->assertSee('module-home__logo', false)
            ->assertDontSee('href="'.route('manajemen-menu.index').'"', false)
            ->assertSessionMissing('active_module');
        $this->get(route('modul.pengaturan'))->assertOk()
            ->assertSee('href="'.route('manajemen-menu.index').'"', false)
            ->assertDontSee('Data</p>', false)->assertSessionHas('active_module', 'pengaturan');
        $this->get(route('manajemen-menu.index'))->assertOk()
            ->assertSee('href="'.route('manajemen-menu.index').'"', false);
        DB::table('menu')->insert([
            ['id' => 4, 'title' => 'Bank KPR', 'route_name' => 'bank-kpr.index', 'id_parent' => 0, 'kategori' => 'master_data'],
            ['id' => 5, 'title' => 'Notaris', 'route_name' => 'notaris.index', 'id_parent' => 0, 'kategori' => 'master_data'],
        ]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 4]);
        Schema::create('bank_kpr', fn (Blueprint $table) => $table->id());
        DB::table('bank_kpr')->insert([['id' => 1], ['id' => 2]]);
        $this->get(route('modul.master-data'))->assertRedirect(route('master-data-dashboard.index'))
            ->assertSessionHas('active_module', 'master_data');
        $this->get(route('master-data-dashboard.index'))->assertOk()
            ->assertSee('Dashboard Master Data')
            ->assertViewHas('statistics', fn ($statistics) => $statistics->count() === 1 && $statistics->first()['count'] === 2)
            ->assertSessionHas('active_module', 'master_data')
            ->assertSee('href="'.route('bank-kpr.index').'"', false)
            ->assertDontSee('href="'.route('manajemen-menu.index').'"', false)
            ->assertDontSee('href="'.route('notaris.index').'"', false);
        $this->get(route('modul.pengaturan'))->assertOk()
            ->assertSee('href="'.route('manajemen-menu.index').'"', false)
            ->assertDontSee('href="'.route('bank-kpr.index').'"', false);
        DB::table('menu')->insert([
            ['id' => 6, 'title' => 'Pemasukan', 'route_name' => 'pemasukan.index', 'id_parent' => 0, 'kategori' => 'keuangan'],
            ['id' => 7, 'title' => 'Pengeluaran', 'route_name' => 'pengeluaran.index', 'id_parent' => 0, 'kategori' => 'keuangan'],
        ]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 6]);
        $this->get(route('modul.keuangan'))->assertRedirect(route('keuangan-dashboard.index'))
            ->assertSessionHas('active_module', 'keuangan');
        $this->get(route('keuangan-dashboard.index'))->assertOk()
            ->assertSee('Dashboard Keuangan')
            ->assertSessionHas('active_module', 'keuangan')
            ->assertSee('href="'.route('pemasukan.index').'"', false)
            ->assertDontSee('href="'.route('pengeluaran.index').'"', false)
            ->assertDontSee('href="'.route('bank-kpr.index').'"', false)
            ->assertDontSee('href="'.route('manajemen-menu.index').'"', false);
        $this->get(route('modul.master-data'))->assertRedirect(route('master-data-dashboard.index'));
        $this->get(route('master-data-dashboard.index'))->assertOk()
            ->assertSee('href="'.route('bank-kpr.index').'"', false)
            ->assertDontSee('href="'.route('pemasukan.index').'"', false);
        DB::table('menu')->insert([
            ['id' => 8, 'title' => 'Pelanggan', 'route_name' => 'customer.index', 'id_parent' => 0, 'kategori' => 'penjualan'],
            ['id' => 9, 'title' => 'Pembayaran', 'route_name' => 'pembayaran.index', 'id_parent' => 0, 'kategori' => 'penjualan'],
        ]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 8]);
        $this->get(route('modul.penjualan'))->assertRedirect(route('beranda.index'))
            ->assertSessionHas('active_module', 'penjualan');
        DB::table('menu')->insert([
            ['id' => 10, 'title' => 'Listrik dan Air', 'route_name' => 'listrik-air.index', 'id_parent' => 0, 'kategori' => 'legalitas'],
            ['id' => 11, 'title' => 'BPHTB', 'route_name' => 'bphtb-ssp.index', 'id_parent' => 0, 'kategori' => 'legalitas'],
        ]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 10]);
        $this->get(route('modul.legalitas'))->assertOk()
            ->assertSessionHas('active_module', 'legalitas')
            ->assertSee('href="'.route('listrik-air.index').'"', false)
            ->assertDontSee('href="'.route('bphtb-ssp.index').'"', false)
            ->assertDontSee('href="'.route('customer.index').'"', false);
        $this->get(route('modul.penjualan'))->assertRedirect(route('beranda.index'))
            ->assertSessionHas('active_module', 'penjualan');
        DB::table('menu')->insert(['id' => 12, 'title' => 'Laporan', 'route_name' => 'laporan.index', 'id_parent' => 0, 'kategori' => 'laporan']);
        $this->get(route('modul.laporan'))->assertOk()
            ->assertSessionHas('active_module', 'laporan')
            ->assertDontSee('href="'.route('laporan.index').'"', false);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 12]);
        $this->get(route('modul.laporan'))->assertOk()
            ->assertSee('href="'.route('laporan.index').'"', false)
            ->assertDontSee('href="'.route('customer.index').'"', false);
        $this->get(route('modul.penjualan'))->assertRedirect(route('beranda.index'))
            ->assertSessionHas('active_module', 'penjualan');
        $this->get(route('modul.index'))->assertOk()->assertSessionMissing('active_module');
    }

    public function test_authenticated_root_redirects_to_module_home(): void
    {
        $this->get('/')->assertRedirect(route('modul.index'));
    }

    public function test_login_redirects_to_module_home_and_resets_selection(): void
    {
        auth()->logout();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('password');
            $table->string('status');
        });
        Schema::create('log_aktivitas_pengguna', function (Blueprint $table) {
            $table->id();
            $table->integer('id_user');
            $table->string('user_name');
            $table->text('aktivitas');
        });
        DB::table('users')->insert(['id' => 1, 'username' => 'tester', 'password' => bcrypt('secret123'), 'status' => 'AKTIF']);
        $this->withSession(['active_module' => 'pengaturan'])->postJson(route('admin.loginPost'), ['username' => 'tester', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('redirect_url', route('modul.index'))
            ->assertSessionMissing('active_module');
    }
}
