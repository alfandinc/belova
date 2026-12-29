@extends('layouts.marketing.app')
@section('title', 'Campaign')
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
    <nav class="pk-crumb" aria-label="Lokasi">
        <a href="{{ url('/marketing/program') }}">Program Kerja</a>
        <i class="fas fa-chevron-right" aria-hidden="true"></i><a href="{{ url('/marketing/program/' . $programId . '?tab=campaign') }}" id="cdCrumbProgram">Program</a>
        <i class="fas fa-chevron-right" aria-hidden="true"></i><span id="cdCrumbCampaign">Campaign</span>
    </nav>
    <div id="cdRoot"><div class="wf-empty">Memuat…</div></div>
</div>

@include('marketing.program.partials.hasil_modal')
@include('marketing.program.partials.item_modal')
@include('marketing.program.partials.salin_modal')
@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr-4.6.13/l10n/id.js') }}"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
@include('marketing.program.partials.js_common')
    var PROGRAM_ID = @json($programId), CAMPAIGN_ID = @json($campaignId);
@include('marketing.program.partials.js_hasil')
@include('marketing.program.partials.js_item_modal')
@include('marketing.program.partials.js_campaign_detail')
});
</script>
@endpush
