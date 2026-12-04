@extends('admin.layout_admin')
@section('content')
<main class="content-wrapper p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ $sppr ? 'Edit SPR' : 'Tambah SPR' }}</h1>
        <a href="{{ route('sppr.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
    <div class="card">
<form id="formData">
                        @csrf
                        <input type="hidden" name="id_booking" id="id_booking" value="{{ $bookingData['id_booking'] ?? $sppr?->id_booking }}">
                        <input type="hidden" id="primary_id" name="primary_id">
                        <div class="card-body">
                            <div class="form-group row" @if(!empty($bookingData) || $sppr?->id_booking) hidden @endif>
                                <label for="id_customer" class="col-sm-3 col-form-label">Customer</label>
                                <div class="col-sm-8">
                                    <select name="id_customer" id="id_customer" class="form-control select-customer">
                                        <option value=""></option>
                                        @foreach ($customerList as $c)
                                            <option value="{{ $c->id }}">{{ $c->nama_lengkap }} ({{ $c->nik }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <hr>
                            <div class="form-group row">
                                <label for="no_sppr" class="col-sm-3 col-form-label">No. SPPR</label>
                                <div class="col-sm-8">
                                    <input type="text" name="no_sppr" id="no_sppr" class="form-control" readonly>
                                </div>
                            </div>

                            <hr>
                            <div class="form-group row">
                                <label for="nama" class="col-sm-3 col-form-label">Nama</label>
                                <div class="col-sm-8">
                                    <input type="text" name="nama" id="nama" class="form-control" readonly>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="alamat" class="col-sm-3 col-form-label">Alamat</label>
                                <div class="col-sm-8">
                                    <textarea name="alamat" id="alamat" class="form-control" readonly rows="2"></textarea>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nik" class="col-sm-3 col-form-label">NIK</label>
                                <div class="col-sm-4">
                                    <input type="text" name="nik" id="nik" class="form-control" readonly>
                                </div>
                                <label for="no_telp" class="col-sm-1 col-form-label">Telp</label>
                                <div class="col-sm-3">
                                    <input type="text" name="no_telp" id="no_telp" class="form-control" readonly>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="pekerjaan" class="col-sm-3 col-form-label">Pekerjaan</label>
                                <div class="col-sm-8">
                                    <input type="text" name="pekerjaan" id="pekerjaan" class="form-control">
                                </div>
                            </div>

                            <hr>
                            <div class="form-group row">
                                <label for="luas_bangunan" class="col-sm-3 col-form-label">Luas Bangunan</label>
                                <div class="col-sm-2">
                                    <div class="input-group">
                                        <input type="text" name="luas_bangunan" id="luas_bangunan" class="form-control" readonly>
                                        <div class="input-group-append">
                                            <span class="input-group-text">m&sup2;</span>
                                        </div>
                                    </div>
                                </div>
                                <label for="luas_tanah" class="col-sm-2 col-form-label">Luas Tanah</label>
                                <div class="col-sm-2">
                                    <div class="input-group">
                                        <input type="text" name="luas_tanah" id="luas_tanah" class="form-control" readonly>
                                        <div class="input-group-append">
                                            <span class="input-group-text">m&sup2;</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="blok" class="col-sm-3 col-form-label">Blok</label>
                                <div class="col-sm-2">
                                    <input type="text" name="blok" id="blok" class="form-control" readonly>
                                </div>
                                <label for="no" class="col-sm-2 col-form-label">No</label>
                                <div class="col-sm-2">
                                    <input type="text" name="no" id="no" class="form-control" readonly>
                                </div>
                            </div>

                            <hr>
                            <div class="form-group row">
                                <label for="harga_jual" class="col-sm-3 col-form-label">Harga Jual</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="harga_jual" id="harga_jual" class="form-control rupiah">
                                    </div>
                                </div>
                                <label for="asumsi_plafon_kpr" class="col-sm-3 col-form-label">Asumsi Plafon KPR</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="asumsi_plafon_kpr" id="asumsi_plafon_kpr" class="form-control rupiah">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="biaya_surat_surat" class="col-sm-3 col-form-label">Biaya Surat-surat</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="biaya_surat_surat" id="biaya_surat_surat" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-6"></div>
                            </div>

                            <div class="form-group row">
                                <label for="biaya_kelebihan_tanah" class="col-sm-3 col-form-label">Biaya Kelebihan Tanah <small class="text-muted">(opsional)</small></label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="biaya_kelebihan_tanah" id="biaya_kelebihan_tanah" class="form-control rupiah">
                                    </div>
                                </div>
                                <label for="biaya_sudut" class="col-sm-3 col-form-label">Biaya Sudut <small class="text-muted">(opsional)</small></label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="biaya_sudut" id="biaya_sudut" class="form-control rupiah">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="biaya_lain_lain" class="col-sm-3 col-form-label">Biaya Lain-lain <small class="text-muted">(opsional)</small></label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="biaya_lain_lain" id="biaya_lain_lain" class="form-control rupiah">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="cicilan_per_bulan" class="col-sm-3 col-form-label">Cicilan per Bulan</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" name="cicilan_per_bulan" id="cicilan_per_bulan" class="form-control rupiah">
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h6 class="font-weight-bold mb-3">Rincian Pembayaran</h6>

                            <div class="form-group row">
                                <label for="jumlah_booking_fee" class="col-sm-3 col-form-label">Booking Fee</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="jumlah_booking_fee" id="jumlah_booking_fee" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_booking" id="keterangan_booking" class="form-control" placeholder="Keterangan booking">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_dp" class="col-sm-3 col-form-label">DP</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_dp" id="nominal_dp" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_dp" id="keterangan_dp" class="form-control" placeholder="Keterangan DP">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_biaya_posisi_unit" class="col-sm-3 col-form-label">Biaya Posisi Unit</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_biaya_posisi_unit" id="nominal_biaya_posisi_unit" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_posisi_unit" id="keterangan_posisi_unit" class="form-control" placeholder="Keterangan posisi unit">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_biaya_kpr" class="col-sm-3 col-form-label">Biaya KPR</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_biaya_kpr" id="nominal_biaya_kpr" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_kpr" id="keterangan_kpr" class="form-control" placeholder="Keterangan KPR">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_blokir_angsuran" class="col-sm-3 col-form-label">Blokir Angsuran</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_blokir_angsuran" id="nominal_blokir_angsuran" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_blokir_angsuran" id="keterangan_blokir_angsuran" class="form-control" placeholder="Keterangan blokir angsuran">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_biaya_materai" class="col-sm-3 col-form-label">Biaya Materai</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_biaya_materai" id="nominal_biaya_materai" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_materai" id="keterangan_materai" class="form-control" placeholder="Keterangan materai">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nominal_biaya_buka_tabungan" class="col-sm-3 col-form-label">Biaya Buka Tabungan</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="nominal_biaya_buka_tabungan" id="nominal_biaya_buka_tabungan" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_tabungan" id="keterangan_tabungan" class="form-control" placeholder="Keterangan tabungan">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="peningkatan_mutu" class="col-sm-3 col-form-label">Biaya Peningkatan SHM</label>
                                <div class="col-sm-3">
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                        <input type="text" name="peningkatan_mutu" id="peningkatan_mutu" class="form-control rupiah">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="keterangan_shm" id="keterangan_shm" class="form-control" placeholder="Keterangan SHM">
                                </div>
                            </div>

                            <hr>
                            <div class="form-group row">
                                <label for="id_marketing" class="col-sm-3 col-form-label">Marketing</label>
                                <div class="col-sm-8">
                                    <select name="id_marketing" id="id_marketing" class="form-select select-marketing">
                                        <option value=""></option>
                                        @foreach ($marketingList as $m)
                                            <option value="{{ $m->id }}">{{ $m->nama_marketing }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="penandatangan" class="col-sm-3 col-form-label">Penandatangan</label>
                                <div class="col-sm-8">
                                    <input type="text" name="penandatangan" id="penandatangan" class="form-control">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="keterangan" class="col-sm-3 col-form-label">Keterangan</label>
                                <div class="col-sm-8">
                                    <textarea name="keterangan" id="keterangan" class="form-control" rows="2"></textarea>
                                </div>
                            </div>

                        </div>
                        <div class="card-footer d-flex justify-content-end">
                            <a href="{{ route('sppr.index') }}" class="btn btn-secondary mr-2">Batal</a>
                            <button type="submit" class="btn btn-primary ms-1" id="submitBtn">
                                <span class="spinner-border spinner-border-sm mx-1 d-none" role="status"
                                    aria-hidden="true"></span>
                                <span class="button-text">Simpan</span>
                            </button>
                        </div>
                    </form>
    </div>
</main>
@endsection
@push('scripts')
<script>
    var audio = new Audio('{{ asset('audio/notification.ogg') }}');
    $(function () {
        $('.select-customer, .select-marketing').select2({ theme: 'bootstrap4', width: '100%', placeholder: 'Pilih data' });
        const isEditing = @json((bool) $sppr);
        const initialData = @json($sppr ?? $bookingData ?? null);
        if (initialData) {
            Object.entries(initialData).forEach(function ([key, value]) {
                const input = document.getElementById(key);
                if (input && value !== null) {
                    input.value = input.classList.contains('rupiah') ? formatNumber(value) : value;
                }
            });
            if (isEditing) {
                $('#primary_id').val(initialData.id);
                $('#id_customer').val(initialData.id_customer).trigger('change.select2').prop('disabled', true);
            } else {
                $('#no_sppr').val(@json($nextNoSppr));
                hitungTotal();
            }
            $('#id_marketing').trigger('change.select2');
        } else {
            $('#no_sppr').val(@json($nextNoSppr));
        }
    });
        $(document).on('change', '#id_customer', function() {
            let id = $(this).val();
            if (!id) {
                $('#nama, #alamat, #nik, #no_telp, #luas_bangunan, #luas_tanah, #blok, #no, #harga_jual, #biaya_surat_surat, #peningkatan_mutu').val('');
                $('#total_yang_harus_dibayar, #cicilan_per_bulan, #asumsi_plafon_kpr, #biaya_kelebihan_tanah, #biaya_sudut, #biaya_lain_lain').val('');
                $('#agama, #pekerjaan').val('');
                $('#id_marketing').val('').trigger('change');
                return;
            }

            const url = '{{ route('sppr.get-customer-detail', ':id') }}'.replace(':id', id);
            $.get(url, function(res) {
                if (res.status === 'success') {
                    let d = res.data;
                    $('#nama').val(d.nama_lengkap || '');
                    $('#alamat').val(d.alamat || '');
                    $('#nik').val(d.nik || '');
                    $('#no_telp').val(d.no_telp || '');
                    $('#luas_bangunan').val(d.luas_bangunan || 0);
                    $('#luas_tanah').val(d.luas_tanah || 0);
                    $('#blok').val(d.blok || '');
                    $('#no').val(d.no || '');
                    $('#harga_jual').val(formatNumber(d.harga_jual) || '');
                    $('#biaya_surat_surat').val(formatNumber(d.biaya_surat_surat) || '');
                    $('#peningkatan_mutu').val(formatNumber(d.peningkatan_mutu) || '');
                    $('#jumlah_booking_fee').val(formatNumber(d.jumlah_booking_fee) || '');
                    $('#pekerjaan').val(d.pekerjaan || '');
                    $('#agama').val(d.agama || '');
                    if (!$('#primary_id').val()) {
                        if (d.id_marketing) {
                            $('#id_marketing').val(d.id_marketing).trigger('change');
                        } else {
                            $('#id_marketing').val('').trigger('change');
                        }
                    }
                    hitungTotal();
                }
            });
        });

        $(document).on('input', '.rupiah', function() {
            let value = $(this).val().replace(/\D/g, '');
            $(this).val(value ? formatRupiah(value) : '');
            hitungTotal();
        });

        function hitungTotal() {
            let hargaJual = unformatNumber($('#harga_jual').val());
            let asumsiPlafon = unformatNumber($('#asumsi_plafon_kpr').val());
            let peningkatanMutu = unformatNumber($('#peningkatan_mutu').val());
            let total = hargaJual - (asumsiPlafon + peningkatanMutu);
            $('#total_yang_harus_dibayar').val(formatNumber(total));
        }

        function formatRupiah(angka) {
            let number_string = angka.replace(/\D/g, ''),
                split = number_string.split(''),
                sisa = split.length % 3,
                rupiah = split.slice(0, sisa).join(''),
                ribuan = split.slice(sisa).join('').match(/\d{3}/g);

            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            return rupiah;
        }

        function formatNumber(num) {
            if (!num && num !== 0) return '';
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function unformatNumber(str) {
            if (!str) return 0;
            return parseInt(str.replace(/\./g, '')) || 0;
        }

        $('#formData').on('submit', function(e) {
            e.preventDefault();

            let submitBtn = $('#submitBtn');
            let spinner = submitBtn.find('.spinner-border');
            let btnText = submitBtn.find('.button-text');

            spinner.removeClass('d-none');
            btnText.text('Menyimpan...');
            submitBtn.prop('disabled', true);

            let id = $('#primary_id').val();
            let url = id ? '{{ route('sppr.update', ['sppr' => ':id']) }}'.replace(':id', id) :
                '{{ route('sppr.store') }}';
            let method = id ? 'PUT' : 'POST';

            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            let formData = new FormData(this);

            if (id) {
                formData.set('id_customer', $('#id_customer').val());
            }

            let rupiahFields = ['harga_jual', 'asumsi_plafon_kpr', 'biaya_surat_surat', 'peningkatan_mutu',
                'biaya_kelebihan_tanah', 'biaya_sudut', 'biaya_lain_lain', 'total_yang_harus_dibayar',
                'jumlah_booking_fee', 'cicilan_per_bulan', 'nominal_dp', 'nominal_biaya_posisi_unit',
                'nominal_biaya_kpr', 'nominal_blokir_angsuran', 'nominal_biaya_materai', 'nominal_biaya_buka_tabungan'
            ];
            rupiahFields.forEach(function(field) {
                let val = $('#' + field).val();
                formData.set(field, unformatNumber(val));
            });

            formData.append('_method', method);

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    window.location.href = '{{ route('sppr.index') }}';
                },
                error: function(xhr) {
                    spinner.addClass('d-none');
                    btnText.text('Simpan');
                    submitBtn.prop('disabled', false);
                    if (xhr.status !== 422) { toastr.error('Gagal menyimpan data. Silakan coba lagi.'); }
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


</script>
@endpush
