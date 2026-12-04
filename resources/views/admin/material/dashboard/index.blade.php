@extends('admin.layout_admin')

@section('content')
    <main class="content-wrapper p-3 p-lg-4 material-dashboard">
        <style>
            .material-dashboard .material-stat { border-radius: 14px; border: 1px solid #e4e8ed; box-shadow: 0 4px 16px rgba(0,0,0,.04); height: calc(100% - 1rem); }
            .material-dashboard .material-stat__icon { width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: #fff0e4; color: #a45622; flex-shrink: 0; }
            .material-dashboard .material-stat__value { font-size: clamp(1.3rem, 2vw, 1.8rem); font-weight: 700; overflow-wrap: anywhere; margin: .75rem 0 .25rem; }
            .material-dashboard .material-stat small { font-size: .875rem; }
            .material-dashboard .card { border-radius: 14px; overflow: hidden; }
            .material-dashboard .material-chart { position: relative; height: 290px; }
        </style>
        <div class="mb-4">
            <h1 class="h4 font-weight-bold mb-1">Dashboard Material</h1>
            <p class="text-muted mb-0">Pantau persediaan gudang dan aktivitas material.</p>
        </div>

        @php
            $cards = [
                ['Jumlah Jenis Barang', number_format($stats['items'], 0, ',', '.'), 'Seluruh jenis barang di gudang', 'fa-boxes-stacked'],
                ['Nilai Persediaan', 'Rp ' . number_format($stats['value'], 0, ',', '.'), 'Stok saat ini × harga beli', 'fa-coins'],
                ['Stok Menipis', number_format($stats['low'], 0, ',', '.'), 'Stok ≤ batas minimal, termasuk habis', 'fa-triangle-exclamation'],
                ['Stok Habis', number_format($stats['empty'], 0, ',', '.'), 'Jenis barang dengan stok ≤ 0', 'fa-box-open'],
                ['Pengajuan Menunggu', number_format($stats['pending'], 0, ',', '.'), 'Belum disetujui, seluruh periode', 'fa-file-signature'],
                ['Pengajuan Disetujui', number_format($stats['approved'], 0, ',', '.'), 'Tanggal pengajuan pada ' . $period, 'fa-file-circle-check'],
                ['Transaksi Barang Masuk', number_format($stats['incoming'], 0, ',', '.'), $period, 'fa-arrow-down-long'],
                ['Transaksi Barang Keluar', number_format($stats['outgoing'], 0, ',', '.'), $period, 'fa-arrow-up-long'],
            ];
        @endphp
        <div class="row">
            @foreach ($cards as [$title, $value, $description, $icon])
                <div class="col-12 col-sm-6 col-xl-3 mb-3">
                    <div class="card material-stat mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h2 class="h6 mb-0 font-weight-bold">{{ $title }}</h2>
                                <span class="material-stat__icon ml-2" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            </div>
                            <div class="material-stat__value">{{ $value }}</div>
                            <small class="text-muted">{{ $description }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card mb-4" aria-labelledby="material-chart-heading">
            <div class="card-header bg-white">
                <h2 id="material-chart-heading" class="h6 font-weight-bold mb-1">Aktivitas Material Enam Bulan Terakhir</h2>
                <p class="text-muted small mb-0">Jumlah transaksi barang masuk dan barang keluar per bulan.</p>
            </div>
            <div class="card-body">
                <div class="material-chart">
                    <canvas id="materialActivityChart" role="img" aria-label="Grafik transaksi barang masuk dan barang keluar enam bulan terakhir"></canvas>
                </div>
                <details class="mt-3">
                    <summary class="text-muted">Lihat angka per bulan</summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Bulan</th><th>Barang Masuk</th><th>Barang Keluar</th></tr></thead>
                            <tbody>
                                @foreach ($chart['labels'] as $i => $label)
                                    <tr><td>{{ $label }}</td><td>{{ $chart['incoming'][$i] }}</td><td>{{ $chart['outgoing'][$i] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </section>

        <section class="card" aria-labelledby="material-low-stock-heading">
            <div class="card-header bg-white">
                <h2 id="material-low-stock-heading" class="h6 font-weight-bold mb-1">Barang dengan Stok Menipis</h2>
                <p class="text-muted small mb-0">Persediaan saat ini yang mencapai atau di bawah batas minimal.</p>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead><tr><th>No</th><th>Nama Barang</th><th>Satuan</th><th>Stok</th><th>Stok Minimal</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($lowStock as $barang)
                                <tr>
                                    <td>{{ $lowStock->firstItem() + $loop->index }}</td>
                                    <td>{{ $barang->nama }}</td>
                                    <td>{{ $barang->satuan?->nama_satuan ?? '-' }}</td>
                                    <td>{{ number_format($barang->stok, 0, ',', '.') }}</td>
                                    <td>{{ number_format($barang->stok_minimal, 0, ',', '.') }}</td>
                                    <td><span class="badge {{ $barang->stok <= 0 ? 'badge-danger' : 'badge-warning' }}">{{ $barang->stok <= 0 ? 'Habis' : 'Menipis' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada barang dengan stok menipis.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($lowStock->hasPages())
                    <div class="p-3">{{ $lowStock->links('pagination::bootstrap-4') }}</div>
                @endif
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    <script>
        $(function () {
            const activity = @json($chart);
            new Chart(document.getElementById('materialActivityChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: activity.labels,
                    datasets: [
                        { label: 'Barang Masuk', data: activity.incoming, backgroundColor: '#318b76' },
                        { label: 'Barang Keluar', data: activity.outgoing, backgroundColor: '#c47945' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { position: 'bottom' },
                    scales: { yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }] }
                }
            });
        });
    </script>
@endpush
