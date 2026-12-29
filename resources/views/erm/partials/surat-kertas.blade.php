{{-- Ukuran kertas of the patient letters; needs public/js/erm-surat-kertas.js on the page --}}
<div class="d-inline-flex align-items-center {{ $class ?? '' }}">
    <span class="mr-2 small text-nowrap">{{ $label ?? 'Ukuran kertas' }}</span>
    <div class="btn-group btn-group-sm" role="group" aria-label="Ukuran kertas surat">
        <button type="button" class="btn btn-primary" data-surat-kertas="a4" aria-pressed="true">A4</button>
        <button type="button" class="btn btn-outline-primary" data-surat-kertas="a5" aria-pressed="false">A5</button>
    </div>
</div>
