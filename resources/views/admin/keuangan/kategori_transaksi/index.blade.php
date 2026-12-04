@extends('admin.layout_admin')
@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header p-3">
                                <div class="d-flex align-content-center justify-content-between">
                                    <h3 class="font-weight-bold text-lg">COA — Chart of Accounts</h3>
                                    <div class="d-flex align-items-center">
                                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal"
                                            data-target="#modalForm">
                                            <i class="fas fa-plus"></i> Tambah Akun
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small">Daftar akun perumahan, pembangunan, jasa, dan operasional. Kelompok akun dan saldo normal digunakan untuk klasifikasi akuntansi; arus kas digunakan pada form pemasukan/pengeluaran. Akun lama yang belum dipetakan ditandai “Belum diklasifikasi”.</p>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label for="filter_jenis_kategori">Arus Kas</label>
                                        <select id="filter_jenis_kategori" class="form-control">
                                            <option value="">Semua</option>
                                            <option value="PEMASUKAN">Pemasukan</option>
                                            <option value="PENGELUARAN">Pengeluaran</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="filter_kelompok">Kelompok Akun</label>
                                        <select id="filter_kelompok" class="form-control">
                                            <option value="">Semua kelompok</option>
                                            @foreach (\App\Models\KategoriTransaksi::GROUPS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <table class="table table-bordered table-striped data-table w-100">
                                    <thead>
                                        <tr>
                                            <th width="50px">No</th>
                                            <th>Kode</th>
                                            <th>Nama Akun</th>
                                            <th>Arus Kas</th>
                                            <th>Kelompok Akun</th>
                                            <th>Saldo Normal</th>
                                            <th width="100px">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade" id="modalForm" tabindex="-1" role="dialog" data-focus="false"
        aria-labelledby="modalFormLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header bg-indigo">
                    <h5 class="modal-title text-white font-weight-bold" id="modalFormLabel"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formData" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="primary_id" name="primary_id">
                    <div class="modal-body">
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Kode</label>
                            <div class="col-sm-8">
                                <input type="text" name="kode" id="kode" class="form-control">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Nama Akun</label>
                            <div class="col-sm-8">
                                <input type="text" name="kategori" id="kategori" class="form-control">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Arus Kas</label>
                            <div class="col-sm-8">
                                <select name="jenis_kategori" id="jenis_kategori"
                                    class="form-control select-jenis-kategori">
                                    <option value=""></option>
                                    <option value="PEMASUKAN">PEMASUKAN</option>
                                    <option value="PENGELUARAN">PENGELUARAN</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="kelompok_akun" class="col-sm-4 col-form-label">Kelompok Akun</label>
                            <div class="col-sm-8">
                                <select id="kelompok_akun" name="kelompok_akun" class="form-control" required>
                                    <option value="">Pilih kelompok</option>
                                    @foreach (\App\Models\KategoriTransaksi::GROUPS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="saldo_normal" class="col-sm-4 col-form-label">Saldo Normal</label>
                            <div class="col-sm-8"><select id="saldo_normal" name="saldo_normal" class="form-control" required><option value="">Pilih saldo normal</option><option value="DEBIT">Debit</option><option value="KREDIT">Kredit</option></select></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary ms-1" id="submitBtn">
                            <span class="spinner-border spinner-border-sm mx-1 d-none" role="status"
                                aria-hidden="true"></span>
                            <span class="button-text">Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        $(document).ready(function() {
            $('.select-jenis-kategori').select2({
                theme: "bootstrap4",
                minimumResultsForSearch: Infinity,
                placeholder: "Pilih Jenis Kategori",
            });
        });

        var audio = new Audio('{{ asset('audio/notification.ogg') }}');
        const accountGroups = @json(\App\Models\KategoriTransaksi::GROUPS);

        $('#kelompok_akun').on('change', function() {
            $('#saldo_normal').val(['ASET', 'HARGA_POKOK', 'BEBAN'].includes(this.value) ? 'DEBIT' : (this.value ? 'KREDIT' : ''));
        });

        $(function() {
            var table = $('.data-table').DataTable({
                processing: true,
                serverSide: false,
                responsive: true,
                ordering: false,
                ajax: "{{ route('kategori-transaksi.index') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'kode',
                        name: 'kode',
                        orderable: false,
                        searchable: true
                    },
                    {
                        data: 'kategori',
                        name: 'kategori',
                        orderable: false,
                        searchable: true,
                    },
                    {
                        data: 'jenis_kategori',
                        name: 'jenis_kategori',
                        orderable: false,
                        searchable: true
                    },
                    {
                        data: 'kelompok_akun', name: 'kelompok_akun', defaultContent: 'Belum diklasifikasi',
                        render: function(data, type) { return type === 'display' ? (accountGroups[data] || 'Belum diklasifikasi') : (data || ''); }
                    },
                    {
                        data: 'saldo_normal', name: 'saldo_normal', defaultContent: '-',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                columnDefs: [{
                    targets: 0,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                }, ]
            });

            $('#filter_jenis_kategori').on('change', function() {
                var jenis = $(this).val();
                table.column(3).search(jenis ? '^' + jenis + '$' : '', true, false).draw();
            });
            $('#filter_kelompok').on('change', function() {
                table.column(4).search(this.value ? '^' + this.value + '$' : '', true, false).draw();
            });
        });

        $(document).on('click', '[data-target="#modalForm"]', function() {
            $('#modalFormLabel').text('Tambah Akun COA');
        });

        $(document).on('click', '.edit-button', function() {
            var url = $(this).data('url');

            $.get(url, function(response) {
                if (response.status === 'success') {
                    $('#modalFormLabel').text('Edit Akun COA');
                    $('#primary_id').val(response.data.id);
                    $('#kode').val(response.data.kode);
                    $('#kategori').val(response.data.kategori);
                    $('#jenis_kategori').val(response.data.jenis_kategori).trigger('change');
                    $('#kelompok_akun').val(response.data.kelompok_akun || '');
                    $('#saldo_normal').val(response.data.saldo_normal || '');

                    $('#modalForm').modal('show');
                }
            });
        });

        $('#modalForm').on('hidden.bs.modal', function() {
            $('#formData')[0].reset();
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();
            $('#jenis_kategori').val('').trigger('change');

            let submitBtn = $('#submitBtn');
            let spinner = submitBtn.find('.spinner-border');
            let btnText = submitBtn.find('.button-text');

            spinner.addClass('d-none');
            btnText.text('Simpan');
            submitBtn.prop('disabled', false);
        });

        $('#formData').on('submit', function(e) {
            e.preventDefault();

            let submitBtn = $('#submitBtn');
            let spinner = submitBtn.find('.spinner-border');
            let btnText = submitBtn.find('.button-text');

            spinner.removeClass('d-none');
            btnText.text('Menyimpan...');
            submitBtn.prop('disabled', true);

            let id = $('#primary_id').val();
            let url = id ? '{{ route('kategori-transaksi.update', ['kategori_transaksi' => ':id']) }}'.replace(':id',
                    id) :
                '{{ route('kategori-transaksi.store') }}';
            let method = id ? 'PUT' : 'POST';

            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            let formData = new FormData(this);
            formData.append('_method', method);

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $('#modalForm').modal('hide');
                    audio.play();
                    let msg = id ? "COA berhasil diupdate!" : "COA berhasil ditambahkan!";
                    toastr.success(msg, "BERHASIL", {
                        progressBar: true,
                        timeOut: 3500,
                        positionClass: "toast-bottom-right",
                    });
                    $('.data-table').DataTable().ajax.reload();
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        audio.play();
                        toastr.error("Ada inputan yang salah!", "GAGAL!", {
                            progressBar: true,
                            timeOut: 3500,
                            positionClass: "toast-bottom-right",
                        });

                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, val) {
                            let input = $('#' + key);
                            input.addClass('is-invalid');
                            input.parent().find('.invalid-feedback').remove();
                            input.parent().append(
                                '<span class="invalid-feedback" role="alert"><strong>' +
                                val[0] + '</strong></span>'
                            );
                        });

                        spinner.addClass('d-none');
                        btnText.text('Simpan');
                        submitBtn.prop('disabled', false);
                    }
                }
            });
        });

        // Hapus data
        $(document).on('click', '.delete-button', function(e) {
            e.preventDefault();

            const form = $(this).closest('form');

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Data ini akan dihapus secara permanen!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<span class="swal-btn-text">Ya, Hapus</span>',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: false,
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-danger mx-2',
                    cancelButton: 'btn btn-secondary'
                },
                preConfirm: () => {
                    return new Promise((resolve) => {
                        const confirmBtn = Swal.getConfirmButton();
                        const btnText = confirmBtn.querySelector('.swal-btn-text');

                        btnText.innerHTML =
                            `<span class="spinner-border spinner-border-sm mx-2" role="status" aria-hidden="true"></span> Menghapus...`;
                        confirmBtn.disabled = true;

                        $.ajax({
                            url: form.attr('action'),
                            method: 'POST',
                            data: form.serialize(),
                            success: function() {
                                audio.play();
                                toastr.success("Data telah dihapus!", "BERHASIL", {
                                    progressBar: true,
                                    timeOut: 3500,
                                    positionClass: "toast-bottom-right"
                                });

                                $('.data-table').DataTable().ajax.reload(null,
                                    false);
                                Swal.close();
                            },
                            error: function() {
                                audio.play();
                                toastr.error("Gagal menghapus data.", "GAGAL!", {
                                    progressBar: true,
                                    timeOut: 3500,
                                    positionClass: "toast-bottom-right"
                                });

                                btnText.innerHTML = `Ya, Hapus`;
                                confirmBtn.disabled = false;
                            }
                        });
                    });
                }
            });
        });
    </script>
@endpush
