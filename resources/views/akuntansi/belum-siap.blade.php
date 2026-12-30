@extends('layouts.finance.app')
@section('title', 'Akuntansi')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
<div class="container-fluid">
    <div class="card mt-3"><div class="card-body">
        <h4 class="mt-0">Akuntansi belum siap</h4>
        <p class="mb-0 text-muted">Tabel databasenya belum dibuat. Minta Admin sistem menjalankan <code>php artisan migrate</code>.</p>
    </div></div>
</div>
@endsection
