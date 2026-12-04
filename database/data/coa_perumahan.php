<?php

// Group, default cash-flow direction, and code => name.
return [
    ['ASET', 'PENGELUARAN', [
        '110101' => 'Kas Kecil', '110102' => 'Bank Operasional',
        '110301' => 'Persediaan Tanah untuk Pengembangan', '110302' => 'Persediaan Material Gudang',
        '110303' => 'Persediaan Rumah dalam Pembangunan', '110304' => 'Persediaan Rumah Siap Jual',
        '110305' => 'Pembangunan Berjalan - Material', '110306' => 'Pembangunan Berjalan - Upah Tukang Harian',
        '110307' => 'Pembangunan Berjalan - Jasa Borongan', '110308' => 'Pembangunan Berjalan - Infrastruktur dan Fasilitas',
        '110309' => 'Pembangunan Berjalan - Perizinan dan Legal',
        '110401' => 'Uang Muka Supplier Material', '110402' => 'Uang Muka Tukang', '110403' => 'Uang Muka Pemborong',
        '110404' => 'Biaya Dibayar di Muka', '120101' => 'Peralatan dan Inventaris Kantor',
        '120102' => 'Kendaraan Operasional', '120103' => 'Peralatan Pembangunan',
    ]],
    ['ASET', 'PEMASUKAN', [
        '110201' => 'Piutang Penjualan Rumah', '110202' => 'Piutang Cicilan Uang Muka Customer',
        '110203' => 'Piutang Pencairan KPR Bank', '110204' => 'Piutang Retensi Pencairan KPR',
        '110205' => 'Piutang Karyawan dan Kasbon',
    ]],
    ['LIABILITAS', 'PENGELUARAN', [
        '210101' => 'Hutang Supplier Material', '210102' => 'Hutang Upah Tukang',
        '210103' => 'Hutang Termin Pemborong', '210104' => 'Hutang Fee Marketing',
        '210105' => 'Hutang Retensi Pemborong', '210106' => 'Hutang Pajak',
    ]],
    ['LIABILITAS', 'PEMASUKAN', [
        '210107' => 'Uang Muka Penjualan dan Booking Customer', '210108' => 'Titipan Biaya Legal dan KPR Customer',
        '220101' => 'Pinjaman Bank dan Pembiayaan Proyek',
    ]],
    ['EKUITAS', 'PEMASUKAN', ['310101' => 'Setoran Modal Pemilik', '310103' => 'Saldo Laba']],
    ['EKUITAS', 'PENGELUARAN', ['310102' => 'Penarikan Modal Pemilik']],
    ['PENDAPATAN', 'PEMASUKAN', [
        '410101' => 'Penjualan Rumah Tunai', '410102' => 'Penjualan Rumah melalui KPR',
        '410103' => 'Penjualan Kavling Tanah', '410104' => 'Pendapatan Peningkatan Mutu dan Tambah Bangunan',
        '410105' => 'Pendapatan Administrasi Penjualan', '410106' => 'Pendapatan Denda dan Pembatalan',
        '710101' => 'Pendapatan Bunga Bank',
    ]],
    ['HARGA_POKOK', 'PENGELUARAN', [
        '510101' => 'Harga Pokok Tanah Unit Terjual', '510102' => 'Harga Pokok Material Unit Terjual',
        '510103' => 'Harga Pokok Upah Tukang Unit Terjual', '510104' => 'Harga Pokok Jasa Borongan Unit Terjual',
        '510105' => 'Harga Pokok Infrastruktur dan Fasilitas Unit Terjual', '510106' => 'Harga Pokok Perizinan dan Legal Unit Terjual',
    ]],
    ['BEBAN', 'PENGELUARAN', [
        '610101' => 'Beban Gaji dan Tunjangan Karyawan', '610102' => 'Beban Sewa Kantor',
        '610103' => 'Beban Listrik Air dan Internet Kantor', '610104' => 'Beban ATK dan Administrasi Kantor',
        '610105' => 'Beban Transportasi BBM dan Perjalanan Dinas', '610106' => 'Beban Konsumsi dan Rapat',
        '610107' => 'Beban Pemeliharaan Kendaraan dan Peralatan', '610108' => 'Beban Keamanan dan Kebersihan',
        '610109' => 'Beban Jasa Profesional dan Konsultan', '610110' => 'Beban Penyusutan Aset Tetap',
        '620101' => 'Beban Fee Marketing Internal', '620102' => 'Beban Komisi Agen dan Broker',
        '620103' => 'Beban Iklan dan Promosi Perumahan', '620104' => 'Beban Pameran dan Acara Pemasaran',
        '630101' => 'Beban Administrasi dan Provisi Bank', '630102' => 'Beban Bunga Pinjaman',
        '630103' => 'Beban Pajak Penghasilan Penjualan Properti', '630104' => 'Beban Pemeliharaan dan Garansi Rumah',
    ]],
];
