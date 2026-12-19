@php
    $tanggal = $sppr->created_at ? \Carbon\Carbon::parse($sppr->created_at)->locale('id') : now()->locale('id');
    $rupiah = fn ($value) => \App\Support\SprMoney::format((int) $value);
    $bulanRomawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $logo = \App\Models\PengaturanMedia::where('jenis_data', 'Logo Aplikasi')->where('stt_aktif', 1)->first();
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pesanan Rumah - {{ $sppr->nama }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font: 11pt "Arial Narrow", Arial, sans-serif; line-height: 1.15; }
        .paper { width: 210mm; min-height: 297mm; margin: auto; padding: 25.4mm; position: relative; }
        .header { position: relative; margin: -13mm -10mm 0; height: 24mm; text-align: center; color: #808080; }
        .header img { position: absolute; top: -1mm; left: -2mm; width: 20mm; height: 21mm; object-fit: contain; }
        .company { margin: 0 0 4mm 22mm; white-space: nowrap; font: bold 19pt "Times New Roman", serif; }
        .address { font-size: 8pt; line-height: 1.15; margin-left: 17mm; }
        h1 { text-align: center; font-size: 11pt; text-decoration: underline; margin: 0; line-height: 1.15; }
        .number { text-align: center; }
        .intro { margin: 12mm 0 2mm; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td { padding: 0; vertical-align: top; overflow-wrap: break-word; }
        .label { width: 65mm; }
        .colon { width: 2.5mm; }
        .section { margin: 5mm 0 2mm; }
        .price-intro { margin-top: 9mm; }
        .signatures { margin-top: 6mm; break-inside: avoid; }
        .signatures .developer { width: 63%; }
        .date { white-space: nowrap; margin-left: -10mm; }
        .signature-space { height: 24mm; }
        .signed { font-weight: bold; }
        .signed .developer { text-decoration: underline; }
        .toolbar { margin: 12px auto; width: 210mm; text-align: right; font-family: Arial, sans-serif; }
        @media screen { body { background: #eee; } .paper { background: white; box-shadow: 0 1px 6px #bbb; } }
        @media print { .toolbar { display: none; } .paper { margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar"><a href="{{ route('sppr.word', $sppr->id) }}">Unduh Word</a> &nbsp; <button type="button" onclick="window.print()">Cetak</button></div>
    <main class="paper">
        <header class="header">
            <img src="{{ asset('config_media/' . ($logo->nama_file ?? 'default.png')) }}" alt="Logo Aplikasi">
            <div class="company">PT. PUTRA ANUGERAH PROPERTINDO</div>
            <div class="address">JL. Dewi Sartika NO. 26 &nbsp;Kel . Abeli ,Kota Kendari , Sulawesi Tenggara, &nbsp;93234<br>putraanugerahpropertindo.pt@gmail.com Telp : ( 0401 ) 3085247 CP : 0819 -3541 - 9225</div>
        </header>
        <h1>SURAT PESANAN RUMAH</h1>
        <div class="number">Nomor : {{ $sppr->no_sppr ?: '...../SPR-GAR3/' . $bulanRomawi[$tanggal->month] . '/' . $tanggal->year }}</div>

        <p class="intro">Yang bertanda tangan di bawah ini ;</p>
        <table>
            <tr><td class="label">Nama Lengkap ( Sesuai KTP )</td><td class="colon">:</td><td>{{ $sppr->nama }}</td></tr>
            <tr><td class="label">Alamat Lengkap</td><td class="colon">:</td><td>{{ $sppr->alamat }}</td></tr>
            <tr><td class="label">No. HP</td><td class="colon">:</td><td>{{ $sppr->no_telp }}</td></tr>
        </table>

        <p class="section">Dengan ini mengajukan pesanan sebidang Tanah &nbsp;Dan Bangunan di ;</p>
        <table>
            <tr><td class="label">Perumahan</td><td class="colon">:</td><td>{{ $namaPerumahan }}</td></tr>
            <tr><td class="label">Type / Luas Tanah</td><td class="colon">:</td><td>{{ $sppr->type_luas_tanah ?: ($sppr->luas_bangunan . ' / ' . $sppr->luas_tanah . ' M²') }}</td></tr>
            <tr><td class="label">Blok / No</td><td class="colon">:</td><td>{{ trim($sppr->blok . ' / ' . $sppr->no, ' /') }}</td></tr>
            <tr><td class="label">Tahun Pembangunan</td><td class="colon">:</td><td>{{ $sppr->tahun_pembangunan ?: $tanggal->year }}</td></tr>
            <tr><td class="label">ID Rumah</td><td class="colon">:</td><td>{{ $sppr->id_rumah ?: '-' }}</td></tr>
        </table>

        <p class="section price-intro">Dengan Harga Pesanan sebagai berikut ;</p>
        <table>
            <tr><td class="label">Harga Jual</td><td class="colon">:</td><td>{{ $rupiah($sppr->harga_jual) }}</td></tr>
            <tr><td class="label">Uang Muka User</td><td class="colon">:</td><td>{{ $rupiah($sppr->uang_muka_user ?? $sppr->nominal_dp) }}</td></tr>
            <tr><td class="label">Subsidi Bantuan Uang Muka (SBUM)</td><td class="colon">:</td><td>{{ $rupiah($sppr->sb_um) }}</td></tr>
            <tr><td class="label">Nilai KPR ( Plafond )</td><td class="colon">:</td><td>{{ $rupiah($sppr->asumsi_plafon_kpr) }}</td></tr>
        </table>

        <table class="signatures">
            <tr><td class="developer"></td><td><div class="date">Kendari, {{ $tanggal->isoFormat('D MMMM Y') }}</div></td></tr>
            <tr><td>Pengembang / Developer</td><td>Calon User</td></tr>
            <tr><td colspan="2" class="signature-space"></td></tr>
            <tr class="signed"><td class="developer">PT. PUTRA ANUGERAH PROPERTINDO<br>( ADI PUTRA, ST)</td><td>( {{ strtoupper($sppr->nama) }} )</td></tr>
        </table>
    </main>
</body>
</html>
