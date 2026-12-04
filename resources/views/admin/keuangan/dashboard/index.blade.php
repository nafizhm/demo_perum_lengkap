@extends('admin.layout_admin')

@section('content')
    <main class="content-wrapper p-3 p-lg-4">
        <h1 class="h4 mb-1">Dashboard Keuangan</h1>
        <p class="text-muted small mb-4">Ringkasan tagihan dan kewajiban pembayaran.</p>
        <div class="row">
            @if ($supplierDebt)
                <div class="col-12 col-md-6 col-xl-4 mb-3">
                    <section class="card h-100 mb-0 border-0 shadow-sm" style="border-radius:16px; overflow:hidden" aria-label="Rekap hutang supplier">
                        <div class="card-body p-3" style="border-top:3px solid #dc9552">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="h6 font-weight-bold mb-0">Hutang Supplier</h2>
                                <span class="d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;border-radius:11px;background:#fff1e3;color:#bd7738"><i class="fas fa-boxes-stacked" aria-hidden="true"></i></span>
                            </div>
                            <div class="text-muted small">Sisa hutang barang masuk</div>
                            <div class="font-weight-bold mb-2" style="font-size:24px;color:#34405a;overflow-wrap:anywhere">Rp {{ number_format($supplierDebt->sisa_bayar, 0, ',', '.') }}</div>
                            <p class="small text-muted mb-3">{{ (int) $supplierDebt->tagihan_aktif }} tagihan aktif <span class="mx-1">·</span> {{ (int) $supplierDebt->supplier_aktif }} supplier</p>
                            <div class="d-flex justify-content-between border-top pt-2 small"><span class="text-muted">Total penerimaan</span><strong>Rp {{ number_format($supplierDebt->nominal, 0, ',', '.') }}</strong></div>
                            <div class="d-flex justify-content-between mt-1 small"><span class="text-muted">Sudah dibayar</span><strong class="text-success">Rp {{ number_format($supplierDebt->terbayar, 0, ',', '.') }}</strong></div>
                            @if ($canViewReceipts)
                                <a href="{{ route('barang-masuk.index') }}" class="small d-inline-block mt-3">Lihat barang masuk <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
                            @endif
                        </div>
                    </section>
                </div>
            @endif
            @if ($customerReceivables)
                <div class="col-12 col-md-6 col-xl-4 mb-3">
                    <section class="card h-100 mb-0 border-0 shadow-sm" style="border-radius:16px;overflow:hidden" aria-label="Rekap piutang customer">
                        <div class="card-body p-3" style="border-top:3px solid #648bd4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="h6 font-weight-bold mb-0">Piutang Customer</h2>
                                <span class="d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;border-radius:11px;background:#edf3ff;color:#527ac1"><i class="fas fa-users" aria-hidden="true"></i></span>
                            </div>
                            <div class="text-muted small">Sisa piutang customer</div>
                            <div class="font-weight-bold mb-2" style="font-size:24px;color:#34405a;overflow-wrap:anywhere">Rp {{ number_format($customerReceivables->sisa_bayar, 0, ',', '.') }}</div>
                            <p class="small text-muted mb-3">{{ (int) $customerReceivables->tagihan_aktif }} tagihan aktif &middot; {{ (int) $customerReceivables->customer_aktif }} customer</p>
                            <div class="d-flex justify-content-between border-top pt-2 small"><span class="text-muted">Total piutang</span><strong>Rp {{ number_format($customerReceivables->nominal, 0, ',', '.') }}</strong></div>
                            <div class="d-flex justify-content-between mt-1 small"><span class="text-muted">Sudah diterima</span><strong class="text-success">Rp {{ number_format($customerReceivables->terbayar, 0, ',', '.') }}</strong></div>
                            <a href="{{ route('piutang.index') }}" class="small d-inline-block mt-3">Lihat piutang <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
                        </div>
                    </section>
                </div>
            @endif
            @if ($kprRetention)
                <div class="col-12 col-md-6 col-xl-4 mb-3">
                    <section class="card h-100 mb-0 border-0 shadow-sm" style="border-radius:16px;overflow:hidden" aria-label="Rekap retensi pencairan KPR">
                        <div class="card-body p-3" style="border-top:3px solid #9071c9">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="h6 font-weight-bold mb-0">Retensi Pencairan KPR</h2>
                                <span class="d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;border-radius:11px;background:#f3edfc;color:#8462be"><i class="fas fa-building-columns" aria-hidden="true"></i></span>
                            </div>
                            <div class="text-muted small">Total retensi tercatat</div>
                            <div class="font-weight-bold mb-2" style="font-size:24px;color:#34405a;overflow-wrap:anywhere">Rp {{ number_format($kprRetention->nominal, 0, ',', '.') }}</div>
                            <p class="small text-muted mb-3">{{ (int) $kprRetention->customer_count }} customer &middot; {{ (int) $kprRetention->jenis_count }} jenis retensi</p>
                            <div class="border-top pt-2 small text-muted">Akumulasi retensi pada transaksi pencairan KPR.</div>
                            <a href="{{ route('keuangan-retensi.index') }}" class="small d-inline-block mt-3">Lihat retensi KPR <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
                        </div>
                    </section>
                </div>
            @endif
        </div>
    </main>
@endsection
