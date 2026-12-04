{{--
    Clear header of one statistic inside a widget: icon, title, one-line explanation and an optional value on
    the right (e.g. the section total). Underlined, so each statistic reads as its own block.
--}}
@props(['icon' => 'bar-chart-2', 'title', 'sub' => null, 'aside' => null])

<div {{ $attributes->merge(['class' => 'dw-sec-head']) }}>
    <span class="dw-sec-icon" aria-hidden="true"><i data-feather="{{ $icon }}"></i></span>
    <div class="dw-sec-text">
        <h4 class="dw-sec-title">{{ $title }}</h4>
        @if ($sub)
            <div class="dw-sec-sub">{{ $sub }}</div>
        @endif
    </div>
    @if ($aside)
        <div class="dw-sec-aside">{{ $aside }}</div>
    @endif
</div>
