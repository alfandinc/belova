@if ($dashboardWidgets->isEmpty())
    <div class="dsh-empty dsh-widgets-empty">
        <div class="dsh-empty-icon"><i data-feather="grid"></i></div>
        <div class="dsh-empty-title">Belum ada widget</div>
        <p class="dsh-empty-text">Role Anda belum diberi akses ke widget dashboard mana pun.</p>
    </div>
@else
    @php($dashboardGroups = \App\Support\Dashboard\DashboardWidgets::grouped($dashboardWidgets))

    {{-- Group filter (script in dashboard/index): "Semua" or one group, remembered in this browser --}}
    @if (count($dashboardGroups) > 1)
        <div class="dsh-group-nav" role="group" aria-label="Filter grup widget">
            <button type="button" class="is-active" data-group-filter="all" aria-pressed="true">
                <i data-feather="grid"></i>Semua<span>{{ $dashboardWidgets->count() }}</span>
            </button>
            @foreach ($dashboardGroups as $group)
                <button type="button" data-group-filter="{{ $group['key'] }}" aria-pressed="false">
                    <i data-feather="{{ $group['icon'] }}"></i>{{ $group['label'] }}<span>{{ $group['widgets']->count() }}</span>
                </button>
            @endforeach
        </div>
    @endif

    {{-- One collapsible section per group (DashboardWidgets::GROUPS). Inside, widgets flow left to right in
         config order and wrap by their column span. A widget with a data class starts as a skeleton and is
         filled from dashboard.widget; one without (e.g. Buku Menu) renders right away. --}}
    @foreach ($dashboardGroups as $group)
        <section class="dsh-group" id="widget-group-{{ $group['key'] }}" data-widget-group="{{ $group['key'] }}">
            <button type="button" class="dsh-group-head" data-group-toggle aria-expanded="true" aria-controls="widget-group-body-{{ $group['key'] }}">
                <span class="dsh-group-icon"><i data-feather="{{ $group['icon'] }}"></i></span>
                <span class="dsh-group-text">
                    <span class="dsh-group-title">{{ $group['label'] }}</span>
                    <span class="dsh-group-sub">{{ $group['sub'] }}</span>
                </span>
                <span class="dsh-group-count">{{ $group['widgets']->count() }} widget</span>
                <i data-feather="chevron-down" class="dsh-group-chevron"></i>
            </button>
            <div class="row dsh-group-body" id="widget-group-body-{{ $group['key'] }}">
                @foreach ($group['widgets'] as $widget)
                    <div class="col-xl-{{ $widget->column_span }} col-12 mb-4"
                         data-widget-slot="{{ $widget->key }}"
                         data-uses-period="{{ $widget->uses_period ? 1 : 0 }}"
                         @if ($widget->class) data-widget-url="{{ route('dashboard.widget', $widget->key) }}" @endif>
                        @if ($widget->class)
                            <x-dash.card :widget="$widget" class="dw-skeleton" aria-busy="true">
                                <div class="dw-skel-line" style="width: 40%"></div>
                                <div class="dw-skel-block"></div>
                                <div class="dw-skel-line" style="width: 85%"></div>
                                <div class="dw-skel-line" style="width: 65%"></div>
                            </x-dash.card>
                        @else
                            @include('dashboard.partials.widget', ['widget' => $widget, 'dashboardFilter' => $dashboardFilter])
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
@endif
