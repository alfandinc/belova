{{--
    Shell of every dashboard widget: header (title, subtitle, optional actions), body, the "Kesimpulan"
    (App\Support\Dashboard\Summary, filled by DashboardWidgets::load) and a footer link.
--}}
@props(['widget', 'subtitle' => null, 'href' => null, 'hrefLabel' => 'Lihat semua'])

@php
    $summary = $widget->summary ?? [];
    $summaryIcon = ['good' => 'check-circle', 'warning' => 'alert-triangle', 'critical' => 'alert-octagon', 'info' => 'info'];
@endphp

<section {{ $attributes->merge(['class' => 'dw']) }} aria-label="{{ $widget->widget_name }}">
    <header class="dw-head">
        <div class="dw-head-main">
            <i data-feather="{{ $widget->icon ?? 'grid' }}" class="dw-icon" aria-hidden="true"></i>
            <div class="dw-head-text">
                <h3 class="dw-title">{{ $widget->widget_name }}</h3>
                @if ($subtitle)
                    <div class="dw-sub">{{ $subtitle }}</div>
                @endif
            </div>
        </div>
        @isset($actions)
            <div class="dw-actions">{{ $actions }}</div>
        @endisset
    </header>

    <div class="dw-body">
        {{ $slot }}
    </div>

    @if (!empty($summary))
        <aside class="dw-summary" aria-label="Kesimpulan">
            <div class="dw-summary-title">Kesimpulan</div>
            <ul class="dw-summary-list">
                @foreach ($summary as $line)
                    <li class="is-{{ $line['tone'] }}">
                        <i data-feather="{{ $summaryIcon[$line['tone']] ?? 'info' }}" aria-hidden="true"></i>
                        <span>{!! $line['html'] !!}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    @endif

    @if ($href || isset($footer))
        <footer class="dw-foot">
            <span class="dw-foot-note">{{ $footer ?? '' }}</span>
            @if ($href)
                <a href="{{ $href }}" class="dw-link">{{ $hrefLabel }} <i data-feather="arrow-right"></i></a>
            @endif
        </footer>
    @endif
</section>
