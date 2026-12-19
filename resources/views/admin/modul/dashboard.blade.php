@extends('admin.layout_admin')

@section('title', $title)

@section('content')
<main class="content-wrapper p-3 p-lg-4" aria-label="{{ $title }}">
    <h1 class="h4 font-weight-bold mb-0">{{ $title }}</h1>
</main>
@endsection
