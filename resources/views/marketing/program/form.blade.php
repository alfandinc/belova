@extends('layouts.marketing.app')
@section('title', $programId ? 'Edit program' : 'Program baru')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">
<style>
@include('marketing.program.partials.styles')
</style>
@endpush

@section('content')
<div class="container-fluid cp-page pd-page pk-form-page">
    <nav class="pk-crumb" aria-label="Lokasi">
        <a href="{{ url('/marketing/program') }}">Program Kerja</a>
        @if($programId)
            <i class="fas fa-chevron-right" aria-hidden="true"></i><a href="{{ url('/marketing/program/' . $programId) }}" id="pfCrumbName">Program</a>
        @endif
        <i class="fas fa-chevron-right" aria-hidden="true"></i><span>{{ $programId ? 'Edit' : 'Program baru' }}</span>
    </nav>
    <div class="pk-form-head">
        <h1 id="pfTitle">{{ $programId ? 'Edit program' : 'Program baru' }}</h1>
    </div>
    <div class="alert alert-warning small d-none" id="pfReapprove">Program ini sudah disetujui. Mengubah nama, unit, periode, plafon, biaya atau target akan <b>mengirim ulang ke Manager</b> untuk di-approve.</div>

    <form id="pfForm" class="pk-oneform" autocomplete="off" novalidate>
        {{-- Info --}}
        <section class="pk-form-sec" data-sec="info">
            <div class="form-row align-items-end">
                <div class="form-group col-12">
                    <label class="d-block" id="pfBrandLabel">Unit <span class="text-danger">*</span></label>
                    <input type="hidden" id="pfBrand">
                    <div class="pk-unit-pick" id="pfUnits" role="radiogroup" aria-labelledby="pfBrandLabel"></div>
                </div>
                <div class="form-group col-12">
                    <label for="pfNama">Nama program <span class="text-danger">*</span></label>
                    <input type="text" id="pfNama" class="form-control" maxlength="150" placeholder="mis. Akuisisi Pasien Baru 2027">
                </div>
                <div class="form-group col-md-5">
                    <label for="pfMulai">Periode <span class="text-danger">*</span></label>
                    <div class="pk-periode">
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="far fa-calendar-alt"></i></span></div>
                            <input type="text" id="pfMulai" class="form-control" aria-label="Bulan mulai" placeholder="Bulan mulai" readonly>
                        </div>
                        <span class="wf-muted">s/d</span>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="far fa-calendar-alt"></i></span></div>
                            <input type="text" id="pfSelesai" class="form-control" aria-label="Bulan selesai" placeholder="Bulan selesai" readonly>
                        </div>
                    </div>
                </div>
                <div class="form-group col-6 col-md-4">
                    <label for="pfPic">PIC</label>
                    <select id="pfPic" class="form-control">
                        <option value="">— belum ditentukan —</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-6 col-md-3">
                    <label for="pfPlafon">Plafon anggaran</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                        <input type="text" inputmode="decimal" id="pfPlafon" class="form-control pk-money" placeholder="tanpa batas">
                    </div>
                </div>
            </div>
        </section>

        {{-- Tujuan & KPI --}}
        <section class="pk-form-sec" data-sec="targets">
            <h2 class="pk-form-sec-t"><i class="fas fa-bullseye" aria-hidden="true"></i>Tujuan &amp; Target / KPI <small>Yang ingin dicapai selama periode program.</small></h2>
            <div class="alert alert-info small py-2 mb-2" id="pfTargetsLock" style="display:none"><i class="fas fa-lock mr-1"></i>Pilih unit dulu untuk mengisi tujuan &amp; KPI.</div>
            <div class="table-responsive">
                <table class="pk-edit-table">
                    <thead><tr><th style="width:24%;min-width:180px">Tujuan</th><th style="min-width:240px">KPI</th><th style="width:150px">Target</th><th style="width:110px">Satuan</th><th style="width:44px"></th></tr></thead>
                    <tbody id="pfTargets"></tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-link px-0 pk-add" id="pfAddTarget"><i class="fas fa-plus mr-1"></i>Tambah KPI</button>
        </section>

        {{-- Biaya umum --}}
        <section class="pk-form-sec" data-sec="kebutuhan">
            <h2 class="pk-form-sec-t"><i class="fas fa-wallet" aria-hidden="true"></i>Biaya umum <small>Opsional · biaya di luar campaign, mis. retainer agency. Biaya event / promo / konten diisi di campaign.</small></h2>
            <div class="table-responsive">
                <table class="pk-edit-table">
                    <thead><tr><th style="min-width:150px">Kategori</th><th style="min-width:200px">Kebutuhan</th><th style="width:90px">Jumlah</th><th style="width:100px">Satuan</th><th style="width:150px">Harga satuan</th><th class="num" style="width:140px">Subtotal</th><th style="width:44px"></th></tr></thead>
                    <tbody id="pfKeb"></tbody>
                    <tfoot><tr><td colspan="5">Total biaya umum</td><td class="num" id="pfKebTotal">Rp 0</td><td></td></tr></tfoot>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-link px-0 pk-add" id="pfAddKeb"><i class="fas fa-plus mr-1"></i>Tambah biaya</button>
        </section>

        <div class="pk-step-error" role="alert" hidden></div>
        <footer class="pk-step-foot">
            <a class="btn btn-light" href="{{ $programId ? url('/marketing/program/' . $programId) : url('/marketing/program') }}">Batal</a>
            <span class="pk-step-gap"></span>
            <button type="submit" class="btn btn-primary" id="pfSave"><i class="fas fa-save mr-2"></i>Simpan</button>
        </footer>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/index.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
@include('marketing.program.partials.js_common')
    var PROGRAM_ID = @json($programId);
@include('marketing.program.partials.js_program_form')
});
</script>
@endpush
