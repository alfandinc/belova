@extends('layouts.marketing.app')
@section('title', 'Program Kerja')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.program.partials.styles')
</style>
@endpush

@section('content')
<div class="container-fluid cp-page pd-page">
    <nav class="pk-crumb" aria-label="Lokasi"><a href="{{ url('/marketing/program') }}"><i class="fas fa-arrow-left mr-1"></i>Program Kerja</a></nav>
    <div id="pdRoot"><div class="wf-empty">Memuat…</div></div>
</div>

@include('marketing.program.partials.hasil_modal')
@include('marketing.program.partials.item_modal')
@include('marketing.program.partials.campaign_modal')
@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr-4.6.13/l10n/id.js') }}"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
@include('marketing.program.partials.js_common')
    var PROGRAM_ID = @json($programId);
    // old links (?campaign=ID) open the campaign page
    if (q.get('campaign')) { window.location.replace(cgUrl(PROGRAM_ID, q.get('campaign'))); return; }
@include('marketing.program.partials.js_hasil')
@include('marketing.program.partials.js_item_modal')
@include('marketing.program.partials.js_detail')
@include('marketing.program.partials.js_campaign_modal')
    loadDetail({ tab: q.get('tab') || 'target', baru: q.get('baru') === '1' });
});
</script>
@endpush
