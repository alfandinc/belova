@extends('layouts.erm.app')

@section('title', 'ERM | MCU')
@section('navbar')
    @include('layouts.erm.navbardetail')
@endsection

@section('content')
@include('erm.partials.modal-alergipasien')
<div class="container-fluid">
    @include('erm.partials.page-header', ['title' => 'MCU'])
    @include('erm.partials.card-identitaspasien')

    {{-- Halaman MCU belum dibuat --}}
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <i class="fas fa-heartbeat fa-2x mb-3"></i>
            <p class="mb-0">Halaman MCU belum tersedia.</p>
        </div>
    </div>
</div>
@endsection
