@extends('admin.layout_admin')
@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid"></div>
        </section>
        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header p-3 d-flex align-items-center justify-content-between">
                        <h3 class="font-weight-bold text-lg mb-0">Statistik Customer Sudah Akad</h3>
                        <a href="{{ route('akad.index') }}" class="btn btn-secondary btn-sm ml-auto">Kembali</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="table-statistik-akad" class="table table-bordered table-striped w-100">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Nama Customer</th>
                                        <th>Lokasi Kavling + Kode Kavling</th>
                                        <th>Jenis Pembelian dan Tanggal Akad</th>
                                        <th>Total Harga</th>
                                        <th>Sudah Terbayar</th>
                                        <th>Sisa Bayar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($customers as $customer)
                                        <tr>
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $customer->nama_lengkap }}</td>
                                            <td>{{ $customer->lokasi->nama_kavling ?? '-' }}<br>{{ $customer->kavling->kode_kavling ?? '-' }}</td>
                                            <td data-order="{{ $customer->tanggal_akad }}">
                                                @php
                                                    $badgeClass = match ($customer->jenis_pembelian) {
                                                        'Pembelian Cash' => 'badge-success',
                                                        'Cash Bertahap' => 'badge-primary',
                                                        'KPR' => 'badge-danger',
                                                        default => 'badge-secondary',
                                                    };
                                                @endphp
                                                <span class="badge {{ $badgeClass }}">{{ $customer->jenis_pembelian ?? '-' }}</span><br>
                                                {{ $customer->tanggal_akad ? \Carbon\Carbon::parse($customer->tanggal_akad)->locale('id')->translatedFormat('d F Y') : '-' }}
                                            </td>
                                            <td class="text-right text-nowrap" data-order="{{ $customer->total_harga ?? 0 }}">Rp {{ number_format($customer->total_harga ?? 0, 0, ',', '.') }}</td>
                                            <td class="text-right text-nowrap" data-order="{{ $customer->total_terbayar ?? 0 }}">Rp {{ number_format($customer->total_terbayar ?? 0, 0, ',', '.') }}</td>
                                            <td class="text-right text-nowrap" data-order="{{ $customer->sisa_bayar }}">Rp {{ number_format($customer->sisa_bayar, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="4">Total Seluruh Customer</th>
                                        <th class="text-right text-nowrap">Rp {{ number_format($customers->sum('total_harga'), 0, ',', '.') }}</th>
                                        <th class="text-right text-nowrap">Rp {{ number_format($customers->sum('total_terbayar'), 0, ',', '.') }}</th>
                                        <th class="text-right text-nowrap">Rp {{ number_format($customers->sum('sisa_bayar'), 0, ',', '.') }}</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
@push('scripts')
    <script>
        $(function() {
            $('#table-statistik-akad').DataTable({
                order: [],
                pageLength: 25,
                columnDefs: [{ targets: 0, orderable: false, searchable: false }],
                language: { emptyTable: 'Belum ada customer yang sudah akad.' }
            }).on('draw.dt', function() {
                var table = $(this).DataTable();
                table.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, index) {
                    cell.textContent = index + 1;
                });
            });
        });
    </script>
@endpush
