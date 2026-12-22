@extends('admin.layout_admin')
@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
            </div><!-- /.container-fluid -->
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header p-3">
                                <div class="d-flex align-content-center justify-content-between">
                                    <h3 class="font-weight-bold text-lg">Data Customer</h3>
                                    <a href="{{ $isArchive ? route('acc-bank.arsip') : route('acc-bank.index') }}" class="btn btn-secondary btn-sm">{{ $isArchive ? 'Kembali ke Arsip SP3K' : 'Kembali ke SP3K' }}</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <input type="hidden" id="id_wawancara" name="id_wawancara" value="{{ $data->id }}">
                                <div class="row align-items-center mb-3">
                                    <label class="col-2 fw-bold">Nama Lengkap</label>
                                    <div class="col-4">
                                        <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control bg-light"
                                            readonly value="{{ $data->customer->nama_lengkap }}">
                                    </div>
                                    <label class="col-1 fw-bold text-end">NIK</label>
                                    <div class="col-5">
                                        <input type="text" name="nik" id="nik" class="form-control bg-light" readonly
                                            value="{{ $data->customer->nik }}">
                                    </div>
                                </div>
                                <div class="row align-items-center mb-3">
                                    <label class="col-2 fw-bold">Alamat KTP</label>
                                    <div class="col-4">
                                        <textarea id="alamat_ktp" name="alamat_ktp" class="form-control bg-light" readonly rows="3">{{ $data->customer->alamat_ktp }}</textarea>
                                    </div>
                                </div>

                                <div class="row align-items-center mb-3">
                                    <label class="col-2 fw-bold">Lokasi Rumah</label>
                                    <div class="col-4">
                                        <input type="text" name="lokasi_rumah" id="lokasi_rumah" class="form-control bg-light"
                                            readonly
                                            value="{{ $data->customer->kavling->kode_kavling }} - {{ $data->customer->lokasi->nama_kavling }}">
                                    </div>
                                    <label class="col-2 fw-bold text-end">Tipe Bangunan</label>
                                    <div class="col-1">
                                        <input type="text" name="tipe_bangunan" id="tipe_bangunan" class="form-control bg-light text-center"
                                            readonly value="{{ $data->customer->kavling->tipe_bangunan }}">
                                    </div>
                                    <label class="col-2 fw-bold text-end">Luas Tanah</label>
                                    <div class="col-1">
                                        <input type="text" name="luas_tanah" id="luas_tanah" class="form-control bg-light text-center"
                                            readonly value="{{ $data->customer->kavling->luas_tanah }}">
                                    </div>
                                </div>
                                <div class="row align-items-center">
                                    <label class="col-2 fw-bold">Harga Rumah</label>
                                    <div class="col-4">
                                        <input type="text" name="harga_rumah" id="harga_rumah" class="form-control bg-light"
                                            readonly
                                            value="{{ number_format($data->customer->kavling->hrg_jual, 0, ',', '.') }}">
                                    </div>
                                    <label class="col-2 fw-bold text-end">Luas Bangunan</label>
                                    <div class="col-1">
                                        <input type="text" name="luas_bangunan" id="luas_bangunan" class="form-control bg-light text-center"
                                            readonly value="{{ $data->customer->kavling->luas_bangunan }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header p-3">
                                <div class="d-flex align-content-center justify-content-between">
                                    <h3 class="font-weight-bold text-lg">Data SP3K</h3>
                                </div>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered w-100 small table-striped data-table">
                                    <thead>
                                        <tr>
                                            <th width="3%">No</th>
                                            <th>Bank KPR</th>
                                            <th>ACC Plafon</th>
                                            <th>Tgl SP3K</th>
                                            <th>Tgl Expired</th>
                                            <th>Sisa Hari</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                                @if (session('success'))
                                    <div class="alert alert-success mt-3">{{ session('success') }}</div>
                                @endif
                                @if ($errors->any())
                                    <div class="alert alert-danger mt-3">{{ $errors->first() }}</div>
                                @endif
                                <h5 class="font-weight-bold mt-4">Angsuran dan Tenor SP3K</h5>
                                @foreach ($sp3kRecords as $sp3k)
                                    <form action="{{ route('acc-bank.update', $sp3k->id) }}" method="POST" class="border rounded p-3 mb-3">
                                        @csrf
                                        @method('PUT')
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="font-weight-bold">No. SP3K: {{ $sp3k->no_sp3k }}</span>
                                            @if ($permissions['edit'])
                                                <a href="{{ route('acc-bank.edit', $sp3k->id) }}" class="btn btn-outline-primary btn-sm">Edit Data SP3K</a>
                                            @endif
                                        </div>
                                        <div class="form-row align-items-end">
                                            <div class="form-group col-md-5">
                                                <label for="angsuran-{{ $sp3k->id }}">Angsuran per Bulan (Rp)</label>
                                                <input id="angsuran-{{ $sp3k->id }}" name="angsuran_per_bulan" type="number" min="1" step="1" required
                                                    class="form-control" value="{{ $sp3k->angsuran_per_bulan }}" @readonly(!$permissions['edit'])>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label for="tenor-{{ $sp3k->id }}">Tenor (Bulan)</label>
                                                <input id="tenor-{{ $sp3k->id }}" name="tenor" type="number" min="1" step="1" required
                                                    class="form-control" value="{{ $sp3k->tenor }}" @readonly(!$permissions['edit'])>
                                            </div>
                                            @if ($permissions['edit'])
                                                <div class="form-group col-md-3"><button class="btn btn-primary" type="submit">Simpan</button></div>
                                            @endif
                                        </div>
                                    </form>
                                @endforeach
                            </div>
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

            let id = $('#id_wawancara').val();
            let url = '{{ route('acc-bank.show', ['acc_bank' => ':id']) }}'.replace(':id', id)

            var table = $('.data-table').DataTable({
                processing: false,
                serverSide: false,
                ordering: false,
                responsive: true,
                ajax: url,
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'bankKPR',
                        name: 'bankKPR',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'acc_plafon',
                        name: 'acc_plafon',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'tgl_terbit_sp3k',
                        name: 'tgl_terbit_sp3k',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'tgl_expired',
                        name: 'tgl_expired',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'sisa_hari',
                        name: 'sisa_hari',
                        orderable: false,
                        searchable: false,
                    }
                ],
                columnDefs: [{
                    targets: 0,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                }, ]
            });
        });
    </script>
@endpush
