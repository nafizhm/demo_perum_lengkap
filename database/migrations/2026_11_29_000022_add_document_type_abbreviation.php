<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_berkas', fn (Blueprint $table) => $table->string('singkatan', 12)->nullable()->after('nama'));
        foreach (DB::table('jenis_berkas')->get() as $type) {
            $name = trim($type->nama);
            $short = mb_strlen($name) <= 12 ? $name : implode('', array_map(
                fn ($word) => mb_substr($word, 0, 1), preg_split('/\s+/u', $name)
            ));
            DB::table('jenis_berkas')->where('id', $type->id)->update(['singkatan' => mb_strtoupper(mb_substr($short, 0, 12))]);
        }
    }

    public function down(): void
    {
        Schema::table('jenis_berkas', fn (Blueprint $table) => $table->dropColumn('singkatan'));
    }
};
