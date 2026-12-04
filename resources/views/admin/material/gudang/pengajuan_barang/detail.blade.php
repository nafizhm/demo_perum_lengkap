@extends('admin.layout_admin')

@section('content')
    <main class="content-wrapper p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Detail Pengajuan Barang #{{ $data->id }}</h1>
            <a href="{{ route('pengajuan-barang.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4 mb-2"><span class="text-muted d-block">Tanggal</span><strong>{{ \Carbon\Carbon::parse($data->tanggal)->translatedFormat('d F Y') }}</strong></div>
                    <div class="col-md-4 mb-2"><span class="text-muted d-block">Supplier</span><strong>{{ $data->supplier?->nama ?? '-' }}</strong></div>
                    <div class="col-md-4 mb-2"><span class="text-muted d-block">Status</span><span class="badge badge-{{ (int) $data->status === 1 ? 'success' : 'warning' }}">{{ (int) $data->status === 1 ? 'Disetujui' : ($data->detail->whereNotNull('approved_at')->isNotEmpty() ? 'Disetujui Sebagian' : 'Pengajuan') }}</span></div>
                </div>
                <p><span class="text-muted">Keterangan:</span> {{ $data->keterangan ?: '-' }}</p>
                <form action="{{ route('pengajuan-barang.approve', $data->id) }}" method="POST" id="approval-form">
                    @csrf
                    @method('PUT')
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                        <h2 class="h5 mb-2">Daftar Barang</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead><tr>
                                <th class="text-center">
                                    @if ($permissions['edit'] && $data->detail->whereNull('approved_at')->isNotEmpty())
                                        <label class="mb-0"><input type="checkbox" id="check-all" class="mr-1" aria-label="Centang Semua">Pilih</label>
                                    @else
                                        Pilih
                                    @endif
                                </th>
                                <th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Harga</th><th>Subtotal</th><th>Persetujuan</th>
                            </tr></thead>
                            <tbody>
                                @forelse ($data->detail as $detail)
                                    <tr>
                                        <td class="text-center">
                                            @if ($detail->approved_at)
                                                <i class="fas fa-check-circle text-success" aria-label="Sudah disetujui"></i>
                                            @elseif ($permissions['edit'])
                                                <input type="checkbox" class="item-check" name="detail_ids[]" value="{{ $detail->id }}" aria-label="Pilih {{ $detail->barang?->nama ?? 'barang' }}" @checked(in_array($detail->id, old('detail_ids', [])))>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $detail->barang?->nama ?? '-' }}</td>
                                        <td class="text-right">{{ number_format($detail->jumlah, 0, ',', '.') }}</td>
                                        <td>{{ $detail->barang?->satuan?->nama_satuan ?? '-' }}</td>
                                        <td class="text-right text-nowrap">Rp {{ number_format($detail->harga_beli, 0, ',', '.') }}</td>
                                        <td class="text-right text-nowrap">Rp {{ number_format($detail->sub_total, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($detail->approved_at)
                                                <span class="badge badge-success">Disetujui</span>
                                                <small class="d-block text-muted">{{ \Carbon\Carbon::parse($detail->approved_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</small>
                                            @else
                                                <span class="badge badge-warning">Menunggu persetujuan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">Belum ada barang.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><th colspan="5" class="text-right">Total Harga</th><th class="text-right text-nowrap">Rp {{ number_format($data->total_harga, 0, ',', '.') }}</th><td></td></tr></tfoot>
                        </table>
                    </div>
                    @if ($permissions['edit'] && $data->detail->whereNull('approved_at')->isNotEmpty())
                        <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
                            <span class="text-muted mb-2" id="selection-summary" aria-live="polite">0 barang dipilih</span>
                            <button type="submit" id="approve-button" class="btn btn-success mb-2" disabled><i class="fas fa-check mr-1" aria-hidden="true"></i>Setujui Barang Terpilih</button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        (() => {
            const items = [...document.querySelectorAll('.item-check')];
            const all = document.getElementById('check-all');
            const button = document.getElementById('approve-button');
            if (!all || !button) return;
            function updateSelection() {
                const count = items.filter(item => item.checked).length;
                all.checked = items.length > 0 && count === items.length;
                all.indeterminate = count > 0 && count < items.length;
                button.disabled = count === 0;
                document.getElementById('selection-summary').textContent = count + ' barang dipilih';
            }
            all.addEventListener('change', () => {
                items.forEach(item => item.checked = all.checked);
                updateSelection();
            });
            items.forEach(item => item.addEventListener('change', updateSelection));
            document.getElementById('approval-form').addEventListener('submit', event => {
                if (!items.some(item => item.checked)) { event.preventDefault(); return; }
                button.disabled = true;
                button.textContent = 'Menyimpan persetujuan...';
            });
            updateSelection();
        })();
    </script>
@endpush
