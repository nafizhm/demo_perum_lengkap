<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JenisBerkasAbbreviationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('jenis_berkas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('singkatan', 12)->nullable();
            $table->integer('urutan');
            $table->boolean('aktif');
        });
        Schema::create('log_aktivitas_pengguna', function (Blueprint $table) {
            $table->id();
            $table->integer('id_user');
            $table->string('user_name');
            $table->text('aktivitas');
        });
        $user = new User;
        $user->id = 1;
        $user->username = 'tester';
        $this->actingAs($user);
    }

    public function test_abbreviation_is_saved_and_returned_for_edit(): void
    {
        $payload = ['nama' => 'Surat Persetujuan Kredit', 'singkatan' => 'SPK', 'urutan' => 1, 'aktif' => 1];
        $this->postJson(route('jenis-berkas.store'), $payload)->assertOk();
        $id = DB::table('jenis_berkas')->value('id');
        $this->getJson(route('jenis-berkas.edit', $id))->assertJsonPath('data.singkatan', 'SPK');
        $payload['singkatan'] = 'SP3K';
        $this->putJson(route('jenis-berkas.update', $id), $payload)->assertOk();
        $this->assertDatabaseHas('jenis_berkas', ['id' => $id, 'singkatan' => 'SP3K']);
    }

    public function test_abbreviation_is_required_and_limited(): void
    {
        $payload = ['nama' => 'Sertifikat', 'urutan' => 1, 'aktif' => 1];
        $this->postJson(route('jenis-berkas.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('singkatan');
        $payload['singkatan'] = str_repeat('A', 13);
        $this->postJson(route('jenis-berkas.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('singkatan');
    }
}
