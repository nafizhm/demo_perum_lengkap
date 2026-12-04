@foreach (['nama_pemilik_kontak_darurat_1' => ['Nama Kontak Darurat', 'text'], 'kontak_darurat_1' => ['No. Telepon Darurat', 'tel'], 'keterangan_kontak_darurat_1' => ['Hubungan / Keterangan', 'text']] as $field => [$label, $type])
    <div class="form-group row">
        <label for="{{ $field }}" class="control-label col-sm-{{ $labelWidth ?? 3 }}">{{ $label }}</label>
        <div class="col-sm-{{ 12 - ($labelWidth ?? 3) }}">
            <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" class="form-control" maxlength="255"
                value="{{ old($field, $data?->{$field} ?? ($field === 'kontak_darurat_1' ? ($data?->no_telp_saudara ?? '') : ($field === 'nama_pemilik_kontak_darurat_1' ? ($data?->nama_saudara ?? '') : ''))) }}"
                placeholder="{{ $field === 'keterangan_kontak_darurat_1' ? 'Contoh: orang tua atau saudara' : $label }}">
        </div>
    </div>
@endforeach
