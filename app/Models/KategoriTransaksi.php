<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KategoriTransaksi extends Model
{
    use HasFactory;

    protected $table = 'kategori_transaksi';

    public const GROUPS = ['ASET' => 'Aset', 'LIABILITAS' => 'Liabilitas', 'EKUITAS' => 'Ekuitas', 'PENDAPATAN' => 'Pendapatan', 'HARGA_POKOK' => 'Harga Pokok', 'BEBAN' => 'Beban'];

    protected $fillable = ['kode', 'kategori', 'jenis_kategori', 'stt_fix', 'kelompok_akun', 'saldo_normal'];

    public $timestamps = false;
}
