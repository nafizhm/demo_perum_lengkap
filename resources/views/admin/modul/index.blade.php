@extends(request()->routeIs('modul.index') ? 'admin.modul.layout' : 'admin.layout_admin')

@include('admin.modul.styles')

@section('content')
<main class="content-wrapper module-home {{ request()->routeIs('modul.index') ? 'module-home--full' : '' }}">
    <div class="module-home__inner">
        @if (request()->routeIs('modul.index'))
            @php
                $logo = \App\Models\PengaturanMedia::where('jenis_data', 'Logo Aplikasi')->where('stt_aktif', 1)->first();
            @endphp
            <div class="module-home__logo">
                <img src="{{ asset('config_media/'.($logo->nama_file ?? 'default.png')) }}" alt="Logo Aplikasi">
            </div>
        @endif
        <div class="module-home__eyebrow">Ruang kerja Anda</div>
        <h1>Semua kebutuhan, satu tempat.</h1>
        <p class="module-home__intro">Kelola aktivitas Anda dengan lebih mudah melalui pilihan modul berikut.</p>

        @include('admin.modul.cards')
    </div>
</main>
@endsection
