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
                        <h3 class="font-weight-bold text-lg mb-0">Data Akad</h3>
                        <a href="{{ route('akad.index') }}" class="btn btn-secondary btn-sm ml-auto">Kembali</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="table-statistik-akad" class="table table-bordered text-center w-100">
                                <thead>
                                    <tr>
                                        <th>NO</th>
                                        <th>NAMA</th>
                                        <th>LOKASI KAVLING</th>
                                        <th>JENIS PEMBELIAN DAN TANGGAL AKAD</th>
                                        <th>ANGSURAN PER BULAN</th>
                                        <th>JANGKA WAKTU</th>
                                        <th>SP3K</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($customers as $customer)
                                        @php($sp3k = $customer->sp3kTerakhir)
                                        <tr class="align-middle">
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $customer->nama_lengkap }}</td>
                                            <td>{{ $customer->lokasi->nama_kavling ?? '-' }}<br>{{ $customer->kavling->kode_kavling ?? '-' }}</td>
                                            <td data-order="{{ $customer->tanggal_akad }}">
                                                {{ $customer->tanggal_akad ? \Carbon\Carbon::parse($customer->tanggal_akad)->locale('id')->translatedFormat('d F Y') : '-' }}<br>
                                                {{ $customer->jenis_pembelian ?? '-' }}
                                            </td>
                                            <td data-order="{{ $sp3k?->angsuran_per_bulan ?? -1 }}">{{ $sp3k?->angsuran_per_bulan !== null ? number_format($sp3k->angsuran_per_bulan, 0, ',', '.') : '-' }}</td>
                                            <td data-order="{{ $sp3k?->tenor ?? -1 }}">{{ $sp3k?->tenor ? $sp3k->tenor . ' BULAN' : '-' }}</td>
                                            <td>
                                                @if ($sp3k?->lampiran)
                                                    <a href="{{ asset('assets/SP3K/' . rawurlencode($sp3k->lampiran)) }}" target="_blank" rel="noopener">LIHAT SP3K/CETAK</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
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
                columnDefs: [
                    { targets: 0, orderable: false, searchable: false },
                    { targets: 6, orderable: false, searchable: false },
                    { targets: '_all', className: 'align-middle' }
                ],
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
