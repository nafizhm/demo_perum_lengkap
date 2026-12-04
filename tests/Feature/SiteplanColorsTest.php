<?php

namespace Tests\Feature;

use App\Models\KavlingPeta;
use App\Models\User;
use App\Support\SiteplanColors;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SiteplanColorsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'siteplan_color_settings' => ['mode', 'ready_color', 'process_color', 'sold_color'],
            'progres_list_penjualan' => ['stage_key', 'status_progres', 'warna', 'urutan'],
            'pengajuan_hold' => ['id_kavling', 'stt_reg'],
            'customer' => ['id_kavling', 'stt_arsip', 'jenis_pembelian'],
            'sppr' => ['id_customer', 'id_booking'],
            'persyaratan_legal' => ['id_customer'],
            'wawancara' => ['id_customer', 'status'],
            'wawancara_sp3k' => ['id_wawancara', 'status'],
            'detail_akad' => ['id_customer', 'status'],
            'bast' => ['id_customer'],
            'menu' => ['route_name'], 'hak_akses' => ['id_user', 'id_menu', 'lihat', 'edit'],
        ] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) { $table->string($column)->nullable(); }
            });
        }
        DB::table('siteplan_color_settings')->insert(['id' => 1, 'mode' => 'rinci', 'ready_color' => '#ffffff', 'process_color' => '#ffff00', 'sold_color' => '#ff0000']);
        foreach (['ready', 'booking', 'spr', 'pemberkasan', 'bank', 'sp3k', 'akad', 'bast'] as $index => $key) {
            DB::table('progres_list_penjualan')->insert(['stage_key' => $key, 'status_progres' => $key, 'warna' => '#'.str_repeat((string) $index, 6), 'urutan' => $index]);
        }
    }

    private function unit($id): KavlingPeta
    {
        $unit = new KavlingPeta;
        $unit->id = $id;
        return $unit;
    }

    public function test_detailed_stages_follow_actual_records_and_pending_spr(): void
    {
        DB::table('pengajuan_hold')->insert(['id' => 1, 'id_kavling' => 1, 'stt_reg' => 1]);
        $this->assertSame('booking', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('sppr')->insert(['id_booking' => 1]);
        $this->assertSame('spr', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('customer')->insert(['id' => 1, 'id_kavling' => 1, 'stt_arsip' => 0]);
        DB::table('persyaratan_legal')->insert(['id_customer' => 1]);
        $this->assertSame('pemberkasan', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('wawancara')->insert(['id' => 1, 'id_customer' => 1, 'status' => 1]);
        $this->assertSame('bank', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('wawancara_sp3k')->insert(['id_wawancara' => 1, 'status' => 1]);
        $this->assertSame('sp3k', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('detail_akad')->insert(['id_customer' => 1, 'status' => 1]);
        $this->assertSame('sp3k', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('detail_akad')->update(['status' => 2]);
        $this->assertSame('akad', (new SiteplanColors)->stageFor($this->unit(1)));
        DB::table('bast')->insert(['id_customer' => 1]);
        $this->assertSame('bast', (new SiteplanColors)->stageFor($this->unit(1)));
        $this->assertCount(8, (new SiteplanColors)->legend());
    }

    public function test_simple_requires_completed_akad_for_all_purchase_types(): void
    {
        foreach (['KPR', 'Pembelian Cash', 'Cash Bertahap'] as $index => $type) {
            $id = $index + 1;
            DB::table('customer')->insert(['id' => $id, 'id_kavling' => $id, 'stt_arsip' => 0, 'jenis_pembelian' => $type]);
            DB::table('detail_akad')->insert(['id_customer' => $id, 'status' => 1]);
        }
        $colors = new SiteplanColors('simple');
        foreach ([1, 2, 3] as $id) { $this->assertSame('#ffff00', $colors->colorFor($this->unit($id))); }
        DB::table('detail_akad')->update(['status' => 2]);
        $colors = new SiteplanColors('simple');
        foreach ([1, 2, 3] as $id) { $this->assertSame('#ff0000', $colors->colorFor($this->unit($id))); }
        $this->assertSame('#ffffff', $colors->colorFor($this->unit(99)));
        $this->assertCount(3, $colors->legend());
    }

    public function test_settings_validate_colors_and_save_both_palettes(): void
    {
        DB::table('menu')->insert(['id' => 1, 'route_name' => 'list-penjualan.index']);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 1, 'lihat' => 1, 'edit' => 1]);
        $user = new User;
        $user->id = 1;
        $this->actingAs($user);
        $data = ['mode' => 'simple', 'ready_color' => '#ffffff', 'process_color' => '#aabbcc', 'sold_color' => '#112233',
            'colors' => DB::table('progres_list_penjualan')->pluck('warna', 'stage_key')->all()];
        $this->post(route('list-penjualan.colors'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('simple', (new SiteplanColors)->mode);
        $this->assertDatabaseHas('siteplan_color_settings', ['process_color' => '#aabbcc']);
        $data['sold_color'] = 'invalid';
        $this->post(route('list-penjualan.colors'), $data)->assertSessionHasErrors('sold_color');
        DB::table('hak_akses')->update(['edit' => 0]);
        $this->post(route('list-penjualan.colors'), $data)->assertForbidden();
    }
}
