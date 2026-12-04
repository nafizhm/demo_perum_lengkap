<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BookingAttachments;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingArchiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'menu' => ['route_name'],
            'hak_akses' => ['id_user', 'id_menu', 'lihat', 'tambah', 'edit', 'hapus'],
            'pengajuan_hold' => ['nama_lengkap', 'no_telp', 'id_kavling', 'id_lokasi', 'id_marketing', 'stt_reg'],
            'kavling_peta' => [], 'lokasi_kavling' => [], 'marketing_offline' => [],
            'pengajuan_hold_tempo' => ['id_pengajuan_hold'],
            'sppr' => ['id_booking', 'nama'],
            'log_aktivitas_pengguna' => ['id_user', 'user_name', 'aktivitas'],
        ] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns, $name) {
                $table->id();
                foreach ($columns as $column) { $table->string($column)->nullable(); }
                if ($name === 'pengajuan_hold') { $table->boolean('is_archived')->default(false); }
                if ($name === 'sppr') { $table->timestamps(); }
            });
        }
        DB::table('menu')->insert(['id' => 1, 'route_name' => 'pengajuan-hold.index']);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 1, 'lihat' => 1, 'hapus' => 1, 'edit' => 1]);
        foreach ([1 => 1, 2 => 2, 3 => 3] as $id => $status) {
            DB::table('pengajuan_hold')->insert(['id' => $id, 'nama_lengkap' => 'Booking '.$id, 'stt_reg' => $status]);
        }
        $user = new User;
        $user->id = 1;
        $user->username = 'tester';
        $this->actingAs($user);
    }

    private function listing(string $route): array
    {
        return $this->getJson(route($route), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->json('data');
    }

    public function test_verified_booking_stays_in_main_list_until_manually_archived(): void
    {
        $this->assertCount(3, $this->listing('pengajuan-hold.index'));
        $this->assertCount(0, $this->listing('pengajuan-hold.arsip'));
        $this->postJson(route('pengajuan-hold.archive', 2))->assertOk();
        $this->assertDatabaseHas('pengajuan_hold', ['id' => 2, 'stt_reg' => 2, 'is_archived' => 1]);
        $this->assertCount(2, $this->listing('pengajuan-hold.index'));
        $archive = $this->listing('pengajuan-hold.arsip');
        $this->assertCount(1, $archive);
        $this->assertStringContainsString('Hapus Permanen', $archive[0]['action']);
    }

    public function test_pending_booking_can_be_archived_and_deleted_without_deleting_spr(): void
    {
        $this->deleteJson(route('pengajuan-hold.destroy', 1))->assertUnprocessable();
        $this->postJson(route('pengajuan-hold.archive', 1))->assertOk();
        DB::table('pengajuan_hold_tempo')->insert(['id_pengajuan_hold' => 1]);
        DB::table('sppr')->insert(['id_booking' => 1, 'nama' => 'SPR tersimpan']);
        $this->mock(BookingAttachments::class)->shouldReceive('files')->once()->andReturn([]);
        $this->deleteJson(route('pengajuan-hold.destroy', 1))->assertOk();
        $this->assertDatabaseMissing('pengajuan_hold', ['id' => 1]);
        $this->assertDatabaseMissing('pengajuan_hold_tempo', ['id_pengajuan_hold' => 1]);
        $this->assertDatabaseHas('sppr', ['nama' => 'SPR tersimpan', 'id_booking' => null]);
    }

    public function test_archive_and_delete_require_permission(): void
    {
        DB::table('hak_akses')->update(['hapus' => 0]);
        $this->postJson(route('pengajuan-hold.archive', 1))->assertForbidden();
        $this->deleteJson(route('pengajuan-hold.destroy', 1))->assertForbidden();
        $this->assertDatabaseHas('pengajuan_hold', ['id' => 1, 'is_archived' => 0]);
    }
}
