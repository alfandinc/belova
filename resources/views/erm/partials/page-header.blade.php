{{--
    One page header for every Rawat Jalan visit page: title, optional subtitle, breadcrumb under it.
    @include('erm.partials.page-header', ['title' => 'E-Lab', 'subtitle' => null, 'section' => 'Rawat Jalan', 'active' => 'E-Lab'])
--}}
@once
    <style>
        .erm-page-head { margin: .75rem 0 .75rem; }
        .erm-page-head-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .erm-page-head-sub {
            margin-left: .35rem;
            font-weight: 400;
            opacity: .7;
        }
        .erm-page-head .breadcrumb {
            margin: .2rem 0 0;
            padding: 0;
            background: transparent;
            font-size: .8rem;
        }
        /* Theme blue on the dark background is 3:1; this one is >= 4.5:1 */
        html.theme-dark .erm-page-head .breadcrumb-item.active { color: #93b8ff; }
        html.theme-light .erm-page-head .breadcrumb-item.active { color: #1d4ed8; }
    </style>
@endonce
<div class="erm-page-head">
    <h3 class="erm-page-head-title">
        {{ $title }}
        @if(! empty($subtitle))
            <span class="erm-page-head-sub">{{ $subtitle }}</span>
        @endif
    </h3>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="javascript:void(0);">ERM</a></li>
        <li class="breadcrumb-item">{{ $section ?? 'Rawat Jalan' }}</li>
        <li class="breadcrumb-item active">{{ $active ?? $title }}</li>
    </ol>
</div>
