@extends('admin.layout_admin')
@section('content')
<div class="content-wrapper p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Edit SP3K</h1>
        <a href="{{ $isArchive ? route('acc-bank.arsip') : route('acc-bank.show', $sp3k->id_wawancara) }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="card">
        <form action="{{ route('acc-bank.update', $sp3k->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="_context" value="{{ $isArchive ? 'arsip' : 'detail' }}">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Customer</strong><p>{{ $sp3k->wawancara?->customer?->nama_lengkap ?? '-' }}</p></div>
                    <div class="col-md-6"><strong>Bank KPR</strong><p>{{ $sp3k->bankKPR?->nama ?? '-' }}</p></div>
                    <div class="col-md-12"><strong>Lokasi Kavling</strong><p>{{ $sp3k->wawancara?->customer?->lokasi?->nama_kavling ?? '-' }} / {{ $sp3k->wawancara?->customer?->kavling?->kode_kavling ?? '-' }}</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="no_sp3k">No. SP3K</label>
                        <input id="no_sp3k" name="no_sp3k" class="form-control" maxlength="255" value="{{ old('no_sp3k', $sp3k->no_sp3k) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="tgl_terbit_sp3k">Tanggal Terbit SP3K</label>
                        <input id="tgl_terbit_sp3k" name="tgl_terbit_sp3k" type="date" class="form-control"
                            value="{{ old('tgl_terbit_sp3k', $sp3k->tgl_terbit_sp3k ? \Carbon\Carbon::parse($sp3k->tgl_terbit_sp3k)->toDateString() : '') }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="acc_plafon">ACC Plafon (Rp)</label>
                        <input id="acc_plafon" name="acc_plafon" inputmode="numeric" class="form-control sp3k-money"
                            value="{{ old('acc_plafon', number_format($sp3k->acc_plafon ?? 0, 0, ',', '.')) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="angsuran_per_bulan">Angsuran per Bulan (Rp)</label>
                        <input id="angsuran_per_bulan" name="angsuran_per_bulan" inputmode="numeric" class="form-control sp3k-money"
                            value="{{ old('angsuran_per_bulan', $sp3k->angsuran_per_bulan !== null ? number_format($sp3k->angsuran_per_bulan, 0, ',', '.') : '') }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="tenor">Jangka Waktu (Bulan)</label>
                        <input id="tenor" name="tenor" type="number" min="1" step="1" class="form-control" value="{{ old('tenor', $sp3k->tenor) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="id_notaris">Notaris</label>
                        <select id="id_notaris" name="id_notaris" class="form-control" required>
                            <option value="">Pilih Notaris</option>
                            @foreach ($notarisList as $notaris)
                                <option value="{{ $notaris->id }}" @selected((string) old('id_notaris', $sp3k->id_notaris) === (string) $notaris->id)>{{ $notaris->nama_notaris }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="catatan_acc">Catatan ACC</label>
                    <textarea id="catatan_acc" name="catatan_acc" class="form-control" rows="3">{{ old('catatan_acc', $sp3k->catatan_acc) }}</textarea>
                </div>
                <div class="form-group">
                    <label for="lampiran">Ganti Lampiran SP3K</label>
                    @if ($sp3k->lampiran)
                        <div class="mb-2"><a href="{{ asset('assets/SP3K/' . rawurlencode($sp3k->lampiran)) }}" target="_blank" rel="noopener">Lihat Lampiran Saat Ini</a></div>
                    @endif
                    <input id="lampiran" name="lampiran" type="file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                    <small class="text-muted">Opsional. PDF/JPG/PNG, maksimal 2 MB. Kosongkan untuk tetap memakai lampiran saat ini.</small>
                </div>
            </div>
            <div class="card-footer text-right"><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    $(document).on('input', '.sp3k-money', function () {
        this.value = this.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
</script>
@endpush
