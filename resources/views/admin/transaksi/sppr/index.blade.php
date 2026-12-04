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
                                    <h3 class="font-weight-bold text-lg">Data SPR</h3>
                                    <div class="d-flex align-items-center">
                                        @if ($permissions['tambah'])
                                            <a href="{{ route('sppr.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Tambah SPR</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                <table class="table table-bordered table-striped data-table w-100">
                                    <thead>
                                        <tr>
                                            <th style="width:35px">No</th>
                                            <th>Nama</th>
                                            <th>Lokasi Unit</th>
                                            <th>Status SPR</th>
                                            <th title="Persentase uang muka terbayar">UM</th>
                                            <th title="Persentase dokumen tersedia">DOK</th>
                                            <th title="Persentase proses pembangunan">PEM</th>
                                            <th>Marketing</th>
                                            <th width="150px">Action</th>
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
            </div>
        </section>

    </div>
@endsection
@push('scripts')
<script>
var audio = new Audio('{{ asset('audio/notification.ogg') }}');
var permissions = @json($permissions);
var showActionColumn = (permissions['edit'] == 1 || permissions['hapus'] == 1);
$(function() {
            var table = $('.data-table').DataTable({
                processing: false,
                serverSide: false,
                ordering: false,
                responsive: false,
                autoWidth: false,
                ajax: "{{ route('sppr.index') }}",
                columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    width: '35px',
                    className: 'text-center text-nowrap'
                }, {
                    data: 'customer_nama',
                    name: 'customer_nama',
                    orderable: false,
                    searchable: true
                }, {
                    data: 'customer_lokasi',
                    name: 'customer_lokasi',
                    orderable: false,
                    searchable: true
                }, {
                    data: 'status_spr',
                    name: 'status_spr',
                    orderable: false,
                    searchable: false,
                    className: 'text-center text-nowrap',
                    width: '95px'
                }, {
                    data: 'um_persen', searchable: false, className: 'text-center', width: '45px'
                }, {
                    data: 'dok_persen', searchable: false, className: 'text-center', width: '45px'
                }, {
                    data: 'pem_persen', searchable: false, className: 'text-center', width: '45px'
                }, {
                    data: 'marketing_nama', searchable: true
                }, {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    visible: true,
                    className: 'text-center'
                }],
                columnDefs: [{
                    targets: 0,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                }]
            });
        });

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
                            '<span class="spinner-border spinner-border-sm mx-2" role="status" aria-hidden="true"></span> Menghapus...';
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
                                $('.data-table').DataTable().ajax.reload(null, false);
                                Swal.close();
                            },
                            error: function() {
                                audio.play();
                                toastr.error("Gagal menghapus data.", "GAGAL!", {
                                    progressBar: true,
                                    timeOut: 3500,
                                    positionClass: "toast-bottom-right"
                                });
                                btnText.innerHTML = 'Ya, Hapus';
                                confirmBtn.disabled = false;
                            }
                        });
                    });
                }
            });
        });
    </script>
@endpush
