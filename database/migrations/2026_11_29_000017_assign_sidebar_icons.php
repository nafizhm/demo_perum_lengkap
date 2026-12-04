<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $icons = [
            'beranda.index' => 'fa-gauge-high',
            'siteplan-penjualan.index' => 'fa-map-location-dot',
            'pengajuan-hold.index' => 'fa-bookmark',
            'sppr.index' => 'fa-file-signature',
            'pengajuan-berkas.index' => 'fa-folder-open',
            'wawancara.index' => 'fa-building-columns',
            'acc-bank.index' => 'fa-file-circle-check',
            'akad.index' => 'fa-handshake',
            'bast.index' => 'fa-key',
            'pindah-unit.index' => 'fa-arrows-rotate',
            'ganti-nama.index' => 'fa-user-pen',
            'pembelian-cancel.index' => 'fa-ban',
            'upload-file.index' => 'fa-cloud-arrow-up',
            'pembayaran.index' => 'fa-money-bill-wave',
            'pemasukan.index' => 'fa-arrow-down-long',
            'pengeluaran.index' => 'fa-arrow-up-long',
            'hutang.index' => 'fa-money-bill-transfer',
            'piutang.index' => 'fa-file-invoice-dollar',
            'kategori-transaksi.index' => 'fa-tags',
            'mutasi-saldo.index' => 'fa-right-left',
            'laporan-arus-kas.index' => 'fa-chart-line',
            'keuangan-retensi.index' => 'fa-vault',
            'retensi.index' => 'fa-shield-halved',
            'laporan-dashboard.index' => 'fa-chart-pie',
            'laporan.index' => 'fa-chart-column',
            'listrik-air.index' => 'fa-plug',
            'bphtb-ssp.index' => 'fa-file-invoice',
            'marketing-offline.index' => 'fa-user-tie',
            'customer.index' => 'fa-users',
            'arsip-customer.index' => 'fa-box-archive',
            'lokasi-kavling.index' => 'fa-location-dot',
            'kavling.index' => 'fa-house',
            'bank-transaksi.index' => 'fa-building-columns',
            'bank-kpr.index' => 'fa-landmark',
            'notaris.index' => 'fa-scale-balanced',
            'jenis-berkas.index' => 'fa-file-lines',
            'berkas-booking.index' => 'fa-file-circle-plus',
            'perusahaan.index' => 'fa-building',
            'pengaturan-profil.index' => 'fa-sliders',
            'pengaturan-pengguna.index' => 'fa-users-gear',
            'hak-akses.index' => 'fa-user-shield',
            'pengaturan-template.index' => 'fa-file-word',
            'list-penjualan.index' => 'fa-list-check',
            'log-aktivitas.index' => 'fa-clock-rotate-left',
            'pengaturan-media.index' => 'fa-images',
            'manajemen-menu.index' => 'fa-sitemap',
        ];
        DB::transaction(function () use ($icons) {
            foreach ($icons as $route => $icon) {
                DB::table('menu')->where('route_name', $route)->update(['icon' => $icon]);
            }
            DB::table('menu')->where('title', 'Legal')->where('route_name', '#')->update(['icon' => 'fa-scale-balanced']);
        });
    }

    public function down(): void
    {
        // Ikon dapat disesuaikan kembali sesuai kebutuhan navigasi.
    }
};
