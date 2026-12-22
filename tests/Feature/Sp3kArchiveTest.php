<?php

namespace Tests\Feature;

use App\Http\Controllers\Transaksi\AccBankController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Sp3kArchiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        foreach ([
            'menu' => ['route_name'],
            'hak_akses' => ['id_user', 'id_menu', 'lihat', 'edit', 'tambah', 'hapus'],
            'customer' => ['nama_lengkap', 'stt_arsip', 'id_status_progres', 'id_lokasi', 'id_kavling'],
            'lokasi_kavling' => ['nama_kavling'],
            'kavling_peta' => ['kode_kavling', 'hrg_jual'],
            'bank_kpr' => ['nama'],
            'notaris' => ['nama_notaris'],
            'akad' => ['tgl_akad'],
            'detail_akad' => ['id_akad', 'id_customer', 'status'],
            'wawancara' => ['id_customer', 'id_bank_kpr', 'status'],
            'wawancara_sp3k' => ['id_wawancara', 'id_bank_kpr', 'id_notaris', 'no_sp3k', 'acc_plafon',
                'angsuran_per_bulan', 'tenor', 'tgl_terbit_sp3k', 'tgl_expired', 'lampiran', 'catatan_acc', 'status'],
            'log_aktivitas_pengguna' => ['id_user', 'user_name', 'aktivitas'],
        ] as $name => $fields) {
            Schema::create($name, function (Blueprint $table) use ($fields) {
                $table->id();
                foreach ($fields as $field) $table->string($field)->nullable();
            });
        }
        DB::table('menu')->insert(['id' => 1, 'route_name' => 'acc-bank.index']);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 1, 'lihat' => 1, 'edit' => 1, 'hapus' => 1]);
        DB::table('notaris')->insert(['id' => 1, 'nama_notaris' => 'Notaris Contoh']);
        DB::table('bank_kpr')->insert(['id' => 1, 'nama' => 'Bank Contoh']);
        DB::table('akad')->insert(['id' => 1, 'tgl_akad' => '2026-12-15']);
        foreach ([1, 2, 3, 4] as $id) {
            DB::table('customer')->insert(['id' => $id, 'nama_lengkap' => 'Customer ' . $id, 'stt_arsip' => $id === 3 ? 1 : 0, 'id_status_progres' => 3]);
            DB::table('wawancara')->insert(['id' => $id, 'id_customer' => $id, 'id_bank_kpr' => 1, 'status' => 2]);
            DB::table('wawancara_sp3k')->insert([
                'id' => $id, 'id_wawancara' => $id, 'id_bank_kpr' => 1, 'id_notaris' => 1,
                'no_sp3k' => 'SP3K-' . $id, 'acc_plafon' => 164350000, 'angsuran_per_bulan' => 1099000,
                'tenor' => 240, 'tgl_terbit_sp3k' => '2026-09-01', 'tgl_expired' => '2026-11-30',
                'lampiran' => 'original.pdf', 'catatan_acc' => 'Catatan', 'status' => $id === 3 ? 2 : 1,
            ]);
        }
        DB::table('detail_akad')->insert([
            ['id_akad' => 1, 'id_customer' => 1, 'status' => 2],
            ['id_akad' => 1, 'id_customer' => 2, 'status' => 1],
            ['id_akad' => 1, 'id_customer' => 3, 'status' => 2],
            ['id_akad' => 999, 'id_customer' => 4, 'status' => 2],
        ]);
        $user = new User;
        $user->forceFill(['id' => 1, 'username' => 'test']);
        $this->actingAs($user);
    }

    public function test_archive_route_is_not_treated_as_a_record_and_requires_login(): void
    {
        $route = app('router')->getRoutes()->match(Request::create('/admin/transaksi/acc-bank/arsip'));
        $this->assertSame('acc-bank.arsip', $route->getName());
        auth()->forgetGuards();
        $this->get(route('acc-bank.arsip'))->assertRedirect(route('login'));
    }

    public function test_archive_lists_only_completed_akad_including_expired_and_archived_customers(): void
    {
        $rows = $this->getJson(route('acc-bank.arsip'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertEquals([3, 1], array_column($rows, 'id'));
        $this->assertStringContainsString(route('acc-bank.edit', 1), $rows[1]['action']);
        $this->assertStringNotContainsString('Batalkan', $rows[1]['action']);
        $this->assertDatabaseHas('wawancara', ['id' => 1, 'status' => 2]);
        $this->assertDatabaseHas('wawancara_sp3k', ['id' => 1, 'status' => 1]);
        $this->getJson(route('acc-bank.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonCount(0, 'data'); // Both remaining approvals have expired.
    }

    public function test_active_list_excludes_completed_customers(): void
    {
        DB::table('wawancara_sp3k')->update(['tgl_expired' => now()->addDays(30)->toDateString()]);
        $rows = $this->getJson(route('acc-bank.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertEquals([4, 2], array_column($rows, 'id'));
    }

    public function test_view_only_user_cannot_edit_archive(): void
    {
        DB::table('hak_akses')->update(['edit' => 0]);
        $rows = $this->getJson(route('acc-bank.arsip'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('data');
        $this->assertStringNotContainsString('Edit SP3K', $rows[0]['action']);
        $this->get(route('acc-bank.edit', 1))->assertForbidden();
        $this->putJson(route('acc-bank.update', 1), ['tenor' => 120, 'angsuran_per_bulan' => 1100000])->assertForbidden();
        DB::table('hak_akses')->update(['lihat' => 0]);
        $this->getJson(route('acc-bank.arsip'), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_edit_updates_sp3k_without_resetting_akad_or_requiring_new_attachment(): void
    {
        $this->put(route('acc-bank.update', 1), [
            '_context' => 'arsip', 'no_sp3k' => 'SP3K-REVISI', 'acc_plafon' => '164.350.000',
            'angsuran_per_bulan' => '1.200.000', 'tenor' => 240, 'id_notaris' => 1,
            'tgl_terbit_sp3k' => '2026-09-01', 'catatan_acc' => '', 'status' => 1, 'id_wawancara' => 2,
        ])->assertRedirect(route('acc-bank.arsip'));
        $this->assertDatabaseHas('wawancara_sp3k', [
            'id' => 1, 'no_sp3k' => 'SP3K-REVISI', 'angsuran_per_bulan' => 1200000, 'tenor' => 240,
            'lampiran' => 'original.pdf', 'catatan_acc' => '', 'id_wawancara' => 1, 'status' => 1,
        ]);
        $this->assertDatabaseHas('detail_akad', ['id_customer' => 1, 'status' => 2]);
        $this->assertDatabaseHas('customer', ['id' => 1, 'id_status_progres' => 3]);
        $this->assertDatabaseHas('wawancara', ['id' => 1, 'status' => 2]);
    }

    public function test_changed_issue_date_recalculates_expiry_and_replacement_attachment_is_saved(): void
    {
        try {
            $this->put(route('acc-bank.update', 3), [
                '_context' => 'arsip', 'tenor' => 180, 'angsuran_per_bulan' => 1300000,
                'tgl_terbit_sp3k' => '2026-12-01',
                'lampiran' => UploadedFile::fake()->create('revisi.pdf', 10, 'application/pdf'),
            ])->assertRedirect(route('acc-bank.arsip'));
            $this->assertDatabaseHas('wawancara_sp3k', ['id' => 3, 'tgl_expired' => '2027-03-01', 'status' => 2]);
            $filename = DB::table('wawancara_sp3k')->where('id', 3)->value('lampiran');
            $this->assertNotSame('original.pdf', $filename);
            $this->assertFileExists(public_path('assets/SP3K/' . $filename));
        } finally {
            $filename = DB::table('wawancara_sp3k')->where('id', 3)->value('lampiran');
            if ($filename !== 'original.pdf' && is_file(public_path('assets/SP3K/' . $filename))) unlink(public_path('assets/SP3K/' . $filename));
        }
    }

    public function test_invalid_edits_do_not_change_existing_sp3k(): void
    {
        $this->putJson(route('acc-bank.update', 1), [
            'tenor' => 0, 'angsuran_per_bulan' => -100, 'acc_plafon' => 'abc', 'id_notaris' => 99,
            'no_sp3k' => '', 'tgl_terbit_sp3k' => 'invalid',
            'lampiran' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'tenor', 'angsuran_per_bulan', 'acc_plafon', 'id_notaris', 'no_sp3k', 'tgl_terbit_sp3k', 'lampiran',
        ]);
        $this->assertDatabaseHas('wawancara_sp3k', ['id' => 1, 'no_sp3k' => 'SP3K-1', 'tenor' => 240]);
    }
}
