@extends('admin.layout_admin')
@push('css')
<style>
    .palette-options { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .palette-option { display:block; background:#fff; border:2px solid #e1e8ee; border-radius:16px; padding:22px; cursor:pointer; height:100%; }
    .palette-option:has(input:checked) { border-color:#0e78a8; background:#f0faff; }
    .palette-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; }
    .palette-color { display:flex; gap:14px; align-items:center; padding:18px; border:1px solid #e5ebf0; border-radius:14px; background:#fff; margin:0; }
    .palette-color input[type=color] { width:44px; height:44px; border:1px solid #ccd5dd; border-radius:10px; padding:3px; background:white; cursor:pointer; flex-shrink:0; }
    @media(max-width:575px) { .palette-options { grid-template-columns:1fr; } }
    body.dark-mode .palette-option, body.dark-mode .palette-color { background:#263643; border-color:#405261; }
</style>
@endpush
@section('content')
<main class="content-wrapper p-3 p-lg-4">
    <h1 class="h4 mb-2">Warna Siteplan Penjualan</h1>
    <p class="text-muted">Pilih tampilan warna dan sesuaikan paletnya. Status unit mengikuti data proses penjualan secara otomatis.</p>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <form action="{{ route('list-penjualan.colors') }}" method="POST">
        @csrf
        <fieldset @disabled(!$permissions['edit'])>
            <legend class="h6">Mode warna utama</legend>
            <div class="palette-options mb-4">
                <label class="palette-option">
                    <input type="radio" name="mode" value="rinci" @checked(old('mode', $settings->mode) === 'rinci')>
                    <strong class="ml-2">Rinci · Tahapan Penjualan</strong>
                    <span class="d-block text-muted mt-2">Ready, Booking, SPR, Pemberkasan, Proses Bank, SP3K, Akad Kredit, dan Serah Terima Unit (BAST).</span>
                </label>
                <label class="palette-option">
                    <input type="radio" name="mode" value="simple" @checked(old('mode', $settings->mode) === 'simple')>
                    <strong class="ml-2">Simple · Tiga Warna</strong>
                    <span class="d-block text-muted mt-2">Ready, Proses, dan Sold. Unit menjadi Sold setelah akad selesai, termasuk pembelian cash dan cash bertahap.</span>
                </label>
            </div>
            <h2 class="h5">Palet Rinci</h2>
            <div class="palette-grid mb-4">
                @foreach($stages as $stage)
                    <label class="palette-color">
                        <input type="color" name="colors[{{ $stage->stage_key }}]" value="{{ old('colors.'.$stage->stage_key, $stage->warna) }}" aria-label="Warna {{ $stage->status_progres }}">
                        <span><strong class="d-block">{{ $stage->status_progres }}</strong><small class="text-muted">Tahap {{ $stage->urutan }}</small></span>
                    </label>
                @endforeach
            </div>
            <h2 class="h5">Palet Simple</h2>
            <div class="palette-grid mb-4">
                @foreach(['ready_color' => ['Ready', 'Belum booking atau proses penjualan'], 'process_color' => ['Proses', 'Sudah booking, belum selesai akad'], 'sold_color' => ['Sold', 'Sudah selesai akad']] as $field => [$label, $description])
                    <label class="palette-color">
                        <input type="color" name="{{ $field }}" value="{{ old($field, $settings->{$field}) }}" aria-label="Warna {{ $label }}">
                        <span><strong class="d-block">{{ $label }}</strong><small class="text-muted">{{ $description }}</small></span>
                    </label>
                @endforeach
            </div>
            @if($permissions['edit'])<button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i> Simpan Warna</button>@endif
        </fieldset>
    </form>
</main>
@endsection

@if(session('success'))
    @push('scripts')
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('success')),
                confirmButtonText: 'OK'
            });
        </script>
    @endpush
@endif
