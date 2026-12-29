{{-- Timeline & Program: one page, tabs that switch without a reload.
     $tab = timeline | program | campaign | event | promo (from the URL), $timeline / $program / $event / $promo = data of each tab
     (Campaign goes with $program); $program and $promo are null for users without access. --}}
@php
    $tabs = array_filter([
        'timeline' => ['Timeline', url('/rencana-tahunan'), $timeline],
        'program' => ['Program Kerja', url('/marketing/program'), $program],
        'campaign' => ['Campaign', url('/marketing/campaign'), $program],
        'event' => ['Event', url('/events'), $event],
        'promo' => ['Promo', url('/marketing/promo'), $promo],
    ], fn ($t) => $t[2] !== null);
    $perluAksi = $program ? (int) (\App\Support\Navigation\MainNavigation::badgesFor(auth()->user())['program_action'] ?? 0) : 0;
@endphp
@extends('layouts.marketing.app')
@section('title', $tabs[$tab][0])
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.rencana_tahunan.partials.styles')
@include('marketing.program.partials.styles')
</style>
@endpush

@section('content')
<div class="container-fluid cp-page">
    <nav class="wf-pagetabs" aria-label="Timeline &amp; Program">
        @foreach($tabs as $key => [$label, $href])
        <a href="{{ $href }}" data-tab="{{ $key }}" data-title="{{ $label }}">{{ $label }}@if($key === 'program') <span id="tabPerlu" title="Program perlu tindakan Anda" @if(!$perluAksi) hidden @endif>{{ $perluAksi }}</span>@endif</a>
        @endforeach
    </nav>
    <div data-pane="timeline" @if($tab !== 'timeline') hidden @endif>
@include('marketing.rencana_tahunan.partials.timeline', $timeline)
    </div>
    @if($program)
    <div data-pane="program" class="pk-pane" @if($tab !== 'program') hidden @endif>
@include('marketing.program.partials.list', $program)
    </div>
    <div data-pane="campaign" class="pk-pane" @if($tab !== 'campaign') hidden @endif>
@include('marketing.program.partials.campaign_list', $program)
    </div>
    @endif
    <div data-pane="event" class="pk-pane" @if($tab !== 'event') hidden @endif>
@include('events.partials.list', $event)
    </div>
    @if($promo)
    <div data-pane="promo" class="pk-pane" @if($tab !== 'promo') hidden @endif>
@include('marketing.promo.partials.list', $promo)
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
@if($program)
<script src="{{ asset('vendor/flatpickr-4.6.13/l10n/id.js') }}"></script>
@endif
@include('marketing.partials.workflow_scripts')
<script>
@include('marketing.rencana_tahunan.partials.js_tabs')
</script>
<script>
@include('marketing.rencana_tahunan.partials.js_timeline', $timeline)
</script>
@if($program)
<script>
@include('marketing.program.partials.js_list', $program)
</script>
@endif
<script>
@include('events.partials.js_list', $event)
</script>
@if($promo)
<script>
@include('marketing.promo.partials.js_list', $promo)
</script>
@endif
<script>$(function () { window.RencanaTabs.start(); });</script>
@endpush
