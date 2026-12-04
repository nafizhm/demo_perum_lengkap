@extends('admin.layout_admin')

@push('css')
<style>
.md-dashboard{background:#f4f6fb;color:#29334b}.md-hero{position:relative;overflow:hidden;border-radius:22px;padding:32px;background:linear-gradient(115deg,#302b63,#6551aa 65%,#8b71c5);color:white;margin-bottom:26px}.md-hero:after{content:'';position:absolute;width:290px;height:290px;border:48px solid #ffffff09;border-radius:50%;right:-50px;top:-100px;pointer-events:none}.md-eyebrow{font-size:11px;letter-spacing:2px;font-weight:700;text-transform:uppercase;opacity:.75}.md-hero h1{font-size:28px;font-weight:700;margin:10px 0}.md-hero p{color:#e1dcee;font-size:14px;margin-bottom:0}.md-date{display:inline-flex;align-items:center;gap:8px;background:#ffffff16;border:1px solid #ffffff24;border-radius:30px;padding:9px 14px;font-size:12px}.md-summary{display:flex;gap:36px;flex-wrap:wrap;margin-top:26px;padding-top:22px;border-top:1px solid #ffffff24}.md-summary strong{display:block;font-size:27px}.md-summary span{font-size:12px;color:#e1dcee}.md-title{font-size:17px;font-weight:700;margin-bottom:5px}.md-caption{font-size:12px;color:#7a8498}.md-stat{display:flex;flex-direction:column;height:100%;padding:22px;border:1px solid #e9edf5;border-radius:17px;background:#fff;color:#29334b;box-shadow:0 5px 18px #26355704;transition:transform .2s,box-shadow .2s}.md-stat:hover{color:#29334b;text-decoration:none;transform:translateY(-4px);box-shadow:0 12px 24px #26355710}.md-stat:focus-visible{outline:3px solid var(--accent);outline-offset:3px}.md-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;color:var(--accent);background:color-mix(in srgb,var(--accent) 12%,white);font-size:20px}.md-label{font-size:13px;font-weight:600;color:#788297;margin:18px 0 4px}.md-number{font-size:34px;font-weight:700;letter-spacing:-1px;margin-bottom:18px}.md-number small{font-size:11px;font-weight:400;letter-spacing:0;color:#8b93a5;margin-left:6px}.md-footer{border-top:1px solid #f0f2f7;padding-top:12px;margin-top:auto;display:flex;justify-content:space-between;align-items:center;font-size:12px;color:var(--accent)}.md-panel{background:#fff;border:1px solid #e9edf5;border-radius:18px;padding:25px;height:100%}.md-bar-row{display:grid;grid-template-columns:minmax(95px,150px) 1fr 55px;gap:14px;align-items:center;margin-top:19px;font-size:12px}.md-track{height:9px;background:#f0f2f8;border-radius:10px;overflow:hidden}.md-fill{height:100%;border-radius:inherit;background:var(--accent)}.md-ring{display:grid;place-items:center;width:160px;height:160px;border-radius:50%;margin:26px auto;background:conic-gradient(#7460d8 calc(var(--coverage) * 1%),#eeebf8 0)}.md-ring-inner{display:flex;flex-direction:column;align-items:center;justify-content:center;width:132px;height:132px;border-radius:50%;background:#fff}.md-ring-inner strong{font-size:31px}@media(max-width:575px){.md-hero{padding:24px}.md-hero h1{font-size:23px}.md-summary{gap:22px}.md-bar-row{grid-template-columns:95px 1fr 40px;gap:8px}}@media(prefers-reduced-motion:reduce){.md-stat{transition:none}}
</style>
@endpush

@section('content')
    @php
        $palette = ['#7460d8', '#2587bb', '#189b87', '#df9540', '#d56c87', '#5577cb'];
        $total = $statistics->sum('count');
        $largest = max(1, $statistics->max('count') ?? 0);
        $populated = $statistics->where('count', '>', 0)->count();
        $coverage = $statistics->count() ? round($populated / $statistics->count() * 100) : 0;
    @endphp
    <main class="content-wrapper p-3 p-lg-4 md-dashboard">
        <section class="md-hero">
            <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:16px">
                <div>
                    <div class="md-eyebrow">Pusat informasi data</div>
                    <h1>Dashboard Master Data</h1>
                    <p>Pantau data utama bisnis Anda dalam satu tampilan yang terorganisir.</p>
                </div>
                <span class="md-date"><i class="far fa-calendar-alt" aria-hidden="true"></i>{{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</span>
            </div>
            <div class="md-summary">
                <div><strong>{{ number_format($total, 0, ',', '.') }}</strong><span>Total entri data</span></div>
                <div><strong>{{ $statistics->count() }}</strong><span>Kategori dapat diakses</span></div>
                <div><strong>{{ $populated }}</strong><span>Kategori berisi data</span></div>
            </div>
        </section>
        <div class="mb-3">
            <h2 class="md-title">Ringkasan master data</h2>
            <span class="md-caption">Pilih kartu untuk membuka dan mengelola data.</span>
        </div>
        <div class="row mb-2">
            @forelse ($statistics as $statistic)
                <div class="col-12 col-sm-6 col-xl-3 mb-3">
                    <a class="md-stat" href="{{ route($statistic['route']) }}" style="--accent:{{ $palette[$loop->index % count($palette)] }}">
                        <span class="md-icon"><i class="fas {{ $statistic['icon'] }}" aria-hidden="true"></i></span>
                        <h3 class="md-label">{{ $statistic['title'] }}</h3>
                        <div class="md-number">{{ number_format($statistic['count'], 0, ',', '.') }}<small>data</small></div>
                        <div class="md-footer"><span>Lihat {{ $statistic['title'] }}</span><i class="fas fa-arrow-right" aria-hidden="true"></i></div>
                    </a>
                </div>
            @empty
                <div class="col-12"><div class="md-panel text-center p-5"><i class="fas fa-database fa-2x mb-3 text-muted" aria-hidden="true"></i><p class="mb-0 text-muted">Belum ada statistik master data yang dapat ditampilkan untuk hak akses Anda.</p></div></div>
            @endforelse
        </div>
        @if ($statistics->isNotEmpty())
            <div class="row">
                <div class="col-12 col-lg-8 mb-3">
                    <section class="md-panel" aria-label="Grafik jumlah data per kategori">
                        <h2 class="md-title">Sebaran data</h2>
                        <p class="md-caption mb-4">Perbandingan jumlah entri pada setiap kategori master data.</p>
                        @foreach ($statistics as $statistic)
                            <div class="md-bar-row" style="--accent:{{ $palette[$loop->index % count($palette)] }}">
                                <span>{{ $statistic['title'] }}</span>
                                <div class="md-track" aria-hidden="true"><div class="md-fill" style="width:{{ $statistic['count'] / $largest * 100 }}%"></div></div>
                                <strong class="text-right">{{ number_format($statistic['count'], 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </section>
                </div>
                <div class="col-12 col-lg-4 mb-3">
                    <section class="md-panel">
                        <h2 class="md-title">Keterisian kategori</h2>
                        <p class="md-caption">Kategori yang sudah memiliki minimal satu entri.</p>
                        <div class="md-ring" style="--coverage:{{ $coverage }}">
                            <div class="md-ring-inner"><strong>{{ $coverage }}%</strong><span class="md-caption">kategori terisi</span></div>
                        </div>
                        <div class="d-flex justify-content-between mb-2"><span class="md-caption"><i class="fas fa-circle mr-2" style="color:#7460d8" aria-hidden="true"></i>Berisi data</span><strong>{{ $populated }}</strong></div>
                        <div class="d-flex justify-content-between"><span class="md-caption"><i class="fas fa-circle mr-2" style="color:#d5cfe9" aria-hidden="true"></i>Belum berisi data</span><strong>{{ $statistics->count() - $populated }}</strong></div>
                        <p class="md-caption mt-4 mb-0">Ringkasan mengikuti hak akses Anda. Jumlah entri tidak menunjukkan kelengkapan isian setiap data.</p>
                    </section>
                </div>
            </div>
        @endif
    </main>
@endsection
