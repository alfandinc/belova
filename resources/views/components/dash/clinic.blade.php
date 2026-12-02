{{--
    One clinic's section inside a widget: a solid header bar in the clinic's color from Klinik Setting
    (logo + full clinic name, text in $klinik->ink for contrast), then the clinic's numbers on a light tint
    of that color. $klinik from App\Support\Dashboard\Clinics.
--}}
@props(['klinik', 'meta' => null])

<section {{ $attributes->merge(['class' => 'dw-clinic']) }} style="--dw-clinic: {{ $klinik->color }}; --dw-clinic-ink: {{ $klinik->ink ?? '#ffffff' }};" aria-label="{{ $klinik->nama }}">
    <header class="dw-clinic-head">
        @if ($klinik->logo)
            <img src="{{ $klinik->logo }}" alt="" class="dw-clinic-logo" loading="lazy">
        @else
            <span class="dw-clinic-logo is-initial" aria-hidden="true">{{ mb_substr($klinik->short, 0, 1) }}</span>
        @endif
        <span class="dw-clinic-title">
            <span class="dw-clinic-name">{{ $klinik->nama }}</span>
            @if ($meta)
                <span class="dw-clinic-meta">{{ $meta }}</span>
            @endif
        </span>
        @isset($aside)
            <span class="dw-clinic-aside">{{ $aside }}</span>
        @endisset
    </header>
    <div class="dw-clinic-body">
        {{ $slot }}
    </div>
</section>
