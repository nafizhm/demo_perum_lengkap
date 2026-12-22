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
                <h6 class="font-weight-bold mt-3">Surat Pesanan Rumah</h6>
                @foreach (['no_sppr' => 'Nomor Surat', 'nama' => 'Nama Lengkap ( Sesuai KTP )', 'alamat' => 'Alamat Lengkap', 'no_telp' => 'No. HP'] as $field => $label)
                    <div class="form-group row">
                        <label for="{{ $field }}" class="col-sm-3 col-form-label">{{ $label }}</label>
                        <div class="col-sm-8">
                            <input type="text" name="{{ $field }}" id="{{ $field }}" class="form-control" required>
                        </div>
                    </div>
                @endforeach
                <hr>
                <h6 class="font-weight-bold mb-3">Tanah dan Bangunan</h6>
                <div class="form-group row">
                    <label for="id_lokasi" class="col-sm-3 col-form-label">Perumahan</label>
                    <div class="col-sm-8">
                        <select name="id_lokasi" id="id_lokasi" class="form-control" required>
                            <option value="">Pilih Perumahan</option>
                            @foreach ($lokasiList as $lokasi)
                                <option value="{{ $lokasi->id }}">{{ $lokasi->nama_kavling }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @foreach (['type_luas_tanah' => 'Type / Luas Tanah', 'blok' => 'Blok', 'no' => 'No', 'tahun_pembangunan' => 'Tahun Pembangunan', 'id_rumah' => 'ID Rumah'] as $field => $label)
                    <div class="form-group row">
                        <label for="{{ $field }}" class="col-sm-3 col-form-label">{{ $label }}</label>
                        <div class="col-sm-8">
                            <input type="text" name="{{ $field }}" id="{{ $field }}" class="form-control" value="{{ $field === 'tahun_pembangunan' ? now()->year : '' }}" required>
                        </div>
                    </div>
                @endforeach
                <hr>
                <h6 class="font-weight-bold mb-3">Harga Pesanan</h6>
                @php
                    $hargaDefaults = [
                        'harga_jual' => 173000000,
                        'uang_muka_user' => 4650000,
                        'sb_um' => 4000000,
                        'asumsi_plafon_kpr' => 164350000,
                    ];
                @endphp
                @foreach (['harga_jual' => 'Harga Jual', 'uang_muka_user' => 'Uang Muka User', 'sb_um' => 'Subsidi Bantuan Uang Muka (SBUM)', 'asumsi_plafon_kpr' => 'Nilai KPR ( Plafond )'] as $field => $label)
                    <div class="form-group row">
                        <label for="{{ $field }}" class="col-sm-3 col-form-label">{{ $label }}</label>
                        <div class="col-sm-8">
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="text" inputmode="numeric" name="{{ $field }}" id="{{ $field }}" class="form-control rupiah" value="{{ $sppr ? '' : number_format($hargaDefaults[$field], 0, ',', '.') }}" required>
                            </div>
                        </div>
                    </div>
                @endforeach
                <input type="hidden" name="nik" id="nik" value="{{ $sppr?->nik ?? $bookingData['nik'] ?? '' }}">
                <input type="hidden" name="luas_bangunan" id="luas_bangunan" value="{{ $sppr?->luas_bangunan ?? $bookingData['luas_bangunan'] ?? 0 }}">
                <input type="hidden" name="luas_tanah" id="luas_tanah" value="{{ $sppr?->luas_tanah ?? $bookingData['luas_tanah'] ?? 0 }}">
                <input type="hidden" name="pekerjaan" id="pekerjaan" value="{{ $sppr?->pekerjaan ?? $bookingData['pekerjaan'] ?? '' }}">
                <input type="hidden" name="biaya_surat_surat" id="biaya_surat_surat" class="rupiah" value="{{ $sppr?->biaya_surat_surat ?? $bookingData['biaya_surat_surat'] ?? 0 }}">
                <input type="hidden" name="biaya_kelebihan_tanah" id="biaya_kelebihan_tanah" class="rupiah" value="{{ $sppr?->biaya_kelebihan_tanah ?? $bookingData['biaya_kelebihan_tanah'] ?? 0 }}">
                <input type="hidden" name="biaya_sudut" id="biaya_sudut" class="rupiah" value="{{ $sppr?->biaya_sudut ?? $bookingData['biaya_sudut'] ?? 0 }}">
                <input type="hidden" name="biaya_lain_lain" id="biaya_lain_lain" class="rupiah" value="{{ $sppr?->biaya_lain_lain ?? $bookingData['biaya_lain_lain'] ?? 0 }}">
                <input type="hidden" name="cicilan_per_bulan" id="cicilan_per_bulan" class="rupiah" value="{{ $sppr?->cicilan_per_bulan ?? $bookingData['cicilan_per_bulan'] ?? 0 }}">
                <input type="hidden" name="jumlah_booking_fee" id="jumlah_booking_fee" class="rupiah" value="{{ $sppr?->jumlah_booking_fee ?? $bookingData['jumlah_booking_fee'] ?? 0 }}">
                <input type="hidden" name="keterangan_booking" id="keterangan_booking" value="{{ $sppr?->keterangan_booking ?? $bookingData['keterangan_booking'] ?? '' }}">
                <input type="hidden" name="nominal_dp" id="nominal_dp" class="rupiah" value="{{ $sppr?->nominal_dp ?? $bookingData['nominal_dp'] ?? 0 }}">
                <input type="hidden" name="keterangan_dp" id="keterangan_dp" value="{{ $sppr?->keterangan_dp ?? $bookingData['keterangan_dp'] ?? '' }}">
                <input type="hidden" name="nominal_biaya_posisi_unit" id="nominal_biaya_posisi_unit" class="rupiah" value="{{ $sppr?->nominal_biaya_posisi_unit ?? $bookingData['nominal_biaya_posisi_unit'] ?? 0 }}">
                <input type="hidden" name="keterangan_posisi_unit" id="keterangan_posisi_unit" value="{{ $sppr?->keterangan_posisi_unit ?? $bookingData['keterangan_posisi_unit'] ?? '' }}">
                <input type="hidden" name="nominal_biaya_kpr" id="nominal_biaya_kpr" class="rupiah" value="{{ $sppr?->nominal_biaya_kpr ?? $bookingData['nominal_biaya_kpr'] ?? 0 }}">
                <input type="hidden" name="keterangan_kpr" id="keterangan_kpr" value="{{ $sppr?->keterangan_kpr ?? $bookingData['keterangan_kpr'] ?? '' }}">
                <input type="hidden" name="nominal_blokir_angsuran" id="nominal_blokir_angsuran" class="rupiah" value="{{ $sppr?->nominal_blokir_angsuran ?? $bookingData['nominal_blokir_angsuran'] ?? 0 }}">
                <input type="hidden" name="keterangan_blokir_angsuran" id="keterangan_blokir_angsuran" value="{{ $sppr?->keterangan_blokir_angsuran ?? $bookingData['keterangan_blokir_angsuran'] ?? '' }}">
                <input type="hidden" name="nominal_biaya_materai" id="nominal_biaya_materai" class="rupiah" value="{{ $sppr?->nominal_biaya_materai ?? $bookingData['nominal_biaya_materai'] ?? 0 }}">
                <input type="hidden" name="keterangan_materai" id="keterangan_materai" value="{{ $sppr?->keterangan_materai ?? $bookingData['keterangan_materai'] ?? '' }}">
                <input type="hidden" name="nominal_biaya_buka_tabungan" id="nominal_biaya_buka_tabungan" class="rupiah" value="{{ $sppr?->nominal_biaya_buka_tabungan ?? $bookingData['nominal_biaya_buka_tabungan'] ?? 0 }}">
                <input type="hidden" name="keterangan_tabungan" id="keterangan_tabungan" value="{{ $sppr?->keterangan_tabungan ?? $bookingData['keterangan_tabungan'] ?? '' }}">
                <input type="hidden" name="peningkatan_mutu" id="peningkatan_mutu" class="rupiah" value="{{ $sppr?->peningkatan_mutu ?? $bookingData['peningkatan_mutu'] ?? 0 }}">
                <input type="hidden" name="keterangan_shm" id="keterangan_shm" value="{{ $sppr?->keterangan_shm ?? $bookingData['keterangan_shm'] ?? '' }}">
                <input type="hidden" name="id_marketing" id="id_marketing" value="{{ $sppr?->id_marketing ?? $bookingData['id_marketing'] ?? '' }}">
                <input type="hidden" name="penandatangan" id="penandatangan" value="{{ $sppr?->penandatangan ?? $bookingData['penandatangan'] ?? '' }}">
                <input type="hidden" name="keterangan" id="keterangan" value="{{ $sppr?->keterangan ?? $bookingData['keterangan'] ?? '' }}">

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
        $('.select-customer').select2({ theme: 'bootstrap4', width: '100%', placeholder: 'Pilih data' });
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
            $('#id_lokasi').val(initialData.id_lokasi || '').trigger('change');
            $('#uang_muka_user').val(formatNumber(initialData.uang_muka_user ?? initialData.nominal_dp ?? 0));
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
                $('#agama, #pekerjaan, #type_luas_tanah, #id_rumah, #uang_muka_user, #sb_um').val('');
                $('#harga_jual, #uang_muka_user, #sb_um, #asumsi_plafon_kpr').each(function () {
                    this.value = this.defaultValue;
                });
                $('#id_lokasi').val('').trigger('change');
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
                    $('#id_lokasi').val(d.id_lokasi || '').trigger('change');
                    $('#type_luas_tanah').val(d.type_luas_tanah || '');
                    $('#id_rumah').val(d.id_rumah || '');
                    $('#sb_um').val(formatNumber(d.sb_um || 0));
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
                , 'uang_muka_user', 'sb_um'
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
                        toastr.error(Object.values(xhr.responseJSON.errors).flat().join(" "), "GAGAL!", {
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
