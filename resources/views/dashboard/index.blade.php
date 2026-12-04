@extends('layouts.erm.app')

@section('title', 'Dashboard')

@section('navbar')
    @include('dashboard.navbar')
@endsection

@section('content')
    @php
        $dashboardHour = now()->hour;
        $dashboardGreeting = $dashboardHour < 11 ? 'Selamat pagi' : ($dashboardHour < 15 ? 'Selamat siang' : ($dashboardHour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $dashboardDisplayName = auth()->user()->name ?? 'User';
        // Only employees with a position get a chip
        $dashboardPosition = $employeePosition->name ?? null;
        $dashboardFormattedRange = \Carbon\Carbon::parse($dashboardFilter['start_date'])->format('d M Y') . ' - ' . \Carbon\Carbon::parse($dashboardFilter['end_date'])->format('d M Y');
    @endphp

    <style>
        .dsh {
            --dsh-ink: #1e293b;
            --dsh-ink-2: #475569;
            --dsh-muted: #64748b;
            --dsh-faint: #94a3b8;
            --dsh-line: #e2e8f0;
            --dsh-line-soft: #eef2f7;
            --dsh-surface: #ffffff;
            --dsh-surface-2: #f8fafc;
            --dsh-accent: #2563eb;
            --dsh-accent-soft: #eff6ff;
            --dsh-danger: #dc2626;
            --dsh-radius: 14px;
            --dsh-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 16px rgba(15, 23, 42, 0.05);
            color: var(--dsh-ink);
            padding-top: 20px;
            padding-bottom: 32px;
        }

        .dsh-card {
            background: var(--dsh-surface);
            border: 1px solid var(--dsh-line);
            border-radius: var(--dsh-radius);
            box-shadow: var(--dsh-shadow);
        }

        /* Header: hero card tinted with the clinic accent (--hero-* vars come from ClinicTheme on the element) */
        .dsh-hero {
            --hero-accent-text: var(--hero-accent-text-light);
            --hero-tint: rgba(var(--hero-accent-rgb), 0.09);
            position: relative;
            overflow: hidden;
            margin-bottom: 20px;
            padding: 14px 18px;
            border: 1px solid rgba(var(--hero-accent-rgb), 0.18);
            border-radius: 14px;
            background:
                radial-gradient(520px 260px at 100% 0%, rgba(var(--hero-accent-rgb), 0.16), transparent 70%),
                linear-gradient(135deg, var(--hero-tint), transparent 60%),
                var(--dsh-surface);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 12px 32px -18px rgba(var(--hero-accent-rgb), 0.45);
        }

        html.theme-dark .dsh-hero {
            --hero-accent-text: var(--hero-accent-text-dark);
            --hero-tint: rgba(var(--hero-accent-rgb), 0.16);
            border-color: rgba(var(--hero-accent-rgb), 0.3);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /* Decorative rings in the corner */
        .dsh-hero-deco {
            position: absolute;
            top: -90px;
            right: -60px;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            border: 36px solid rgba(var(--hero-accent-rgb), 0.06);
            pointer-events: none;
        }

        .dsh-hero-deco::after {
            content: '';
            position: absolute;
            inset: 40px;
            border-radius: 50%;
            border: 1px dashed rgba(var(--hero-accent-rgb), 0.25);
        }

        .dsh-hero-top {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .dsh-hero-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .dsh-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.25;
            color: var(--dsh-ink);
            letter-spacing: -0.01em;
        }

        .dsh-title-name {
            background: linear-gradient(90deg, var(--hero-accent-text), var(--hero-accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .dsh-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 10px;
            border-radius: 999px;
            background: rgba(var(--hero-accent-rgb), 0.12);
            color: var(--hero-accent-text);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .dsh-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .dsh-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 38px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid var(--dsh-line);
            background: var(--dsh-surface);
            color: var(--dsh-ink-2);
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: border-color 0.15s ease, background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .dsh-btn:hover,
        .dsh-btn:focus {
            border-color: var(--dsh-faint);
            background: var(--dsh-surface-2);
            color: var(--dsh-ink);
            text-decoration: none;
        }

        .dsh-btn-primary {
            background: linear-gradient(135deg, var(--hero-accent), var(--hero-accent-deep));
            border-color: transparent;
            color: #fff;
            box-shadow: 0 8px 18px -10px rgba(var(--hero-accent-rgb), 0.9);
        }

        .dsh-btn-primary:hover,
        .dsh-btn-primary:focus {
            background: linear-gradient(135deg, var(--hero-accent), var(--hero-accent-deep));
            border-color: transparent;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -10px rgba(var(--hero-accent-rgb), 1);
        }

        .dsh-btn .feather {
            width: 16px;
            height: 16px;
        }

        .dsh-btn-count {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--dsh-danger);
            color: #fff;
            font-size: 0.7rem;
            line-height: 20px;
            text-align: center;
        }

        /* Akses cepat: the role's most used pages */
        .dsh-quick {
            position: relative;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed rgba(var(--hero-accent-rgb), 0.25);
        }

        .dsh-quick-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 8px;
        }

        .dsh-quick-item {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            padding: 7px 10px;
            border-radius: 10px;
            border: 1px solid var(--dsh-line);
            background: var(--dsh-surface);
            color: var(--dsh-ink);
            text-decoration: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .dsh-quick-item:hover,
        .dsh-quick-item:focus {
            border-color: rgba(var(--hero-accent-rgb), 0.45);
            box-shadow: 0 8px 20px -14px rgba(var(--hero-accent-rgb), 0.8);
            transform: translateY(-2px);
            color: var(--dsh-ink);
            text-decoration: none;
        }

        .dsh-quick-icon {
            flex-shrink: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(var(--hero-accent-rgb), 0.12);
            color: var(--hero-accent-text);
            transition: background 0.15s ease, color 0.15s ease;
        }

        .dsh-quick-item:hover .dsh-quick-icon,
        .dsh-quick-item:focus .dsh-quick-icon {
            background: linear-gradient(135deg, var(--hero-accent), var(--hero-accent-deep));
            color: #fff;
        }

        .dsh-quick-icon .feather {
            width: 18px;
            height: 18px;
        }

        .dsh-quick-text {
            flex: 1 1 auto;
            min-width: 0;
        }

        .dsh-quick-title,
        .dsh-quick-hint {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dsh-quick-title {
            font-size: 0.875rem;
            font-weight: 600;
        }

        .dsh-quick-hint {
            font-size: 0.75rem;
            color: var(--dsh-muted);
        }

        .dsh-quick-arrow {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
            color: var(--dsh-faint);
            transition: transform 0.15s ease, color 0.15s ease;
        }

        .dsh-quick-item:hover .dsh-quick-arrow {
            transform: translateX(2px);
            color: var(--hero-accent-text);
        }

        @media (max-width: 575.98px) {
            .dsh-hero {
                padding: 12px 14px;
            }

            .dsh-title {
                font-size: 1.1rem;
            }

            .dsh-quick-grid {
                grid-template-columns: 1fr 1fr;
            }

            .dsh-quick-hint,
            .dsh-quick-arrow {
                display: none;
            }
        }

        .dsh-empty {
            text-align: center;
            padding: 28px 16px;
            color: var(--dsh-muted);
        }

        .dsh-empty-icon {
            width: 44px;
            height: 44px;
            margin: 0 auto 10px;
            border-radius: 12px;
            background: var(--dsh-surface-2);
            border: 1px solid var(--dsh-line);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--dsh-faint);
        }

        .dsh-empty-icon .feather {
            width: 20px;
            height: 20px;
        }

        .dsh-empty-title {
            font-weight: 600;
            color: var(--dsh-ink-2);
            margin-bottom: 2px;
        }

        .dsh-empty-text {
            font-size: 0.85rem;
            margin: 0;
        }

        /* Widget section */
        .dsh-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin: 8px 0 14px;
            padding-top: 20px;
            border-top: 1px solid var(--dsh-line);
        }

        .dsh-section-title {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dsh-ink);
        }

        .dsh-section-sub {
            font-size: 0.8rem;
            color: var(--dsh-muted);
        }

        /* Widget groups (partials/widgets_grid, DashboardWidgets::GROUPS): jump links + collapsible sections */
        .dsh-group-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 0 0 18px;
        }

        .dsh-group-nav button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border: 1px solid var(--dsh-line);
            border-radius: 6px;
            background: var(--dsh-surface);
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--dsh-ink-2);
            cursor: pointer;
        }

        .dsh-group-nav button:hover,
        .dsh-group-nav button:focus-visible {
            color: var(--dsh-accent);
            border-color: var(--dsh-accent);
            outline: none;
        }

        /* The active filter: filled with the accent */
        .dsh-group-nav button.is-active {
            background: var(--dsh-accent);
            border-color: var(--dsh-accent);
            color: #fff;
        }

        .dsh-group-nav button.is-active span {
            color: rgba(255, 255, 255, 0.85);
        }

        .dsh-group-nav button.is-search-hidden {
            display: none;
        }

        .dsh-group.is-filter-hidden {
            display: none;
        }

        .dsh-group-nav .feather {
            width: 14px;
            height: 14px;
        }

        .dsh-group-nav span {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--dsh-muted);
        }

        .dsh-group {
            margin-bottom: 8px;
        }

        .dsh-group.is-search-hidden {
            display: none;
        }

        .dsh-group-head {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            margin: 0 0 14px;
            padding: 10px 0;
            border: 0;
            border-bottom: 2px solid var(--dsh-line);
            background: none;
            text-align: left;
            color: var(--dsh-ink);
            cursor: pointer;
        }

        .dsh-group-head:focus-visible {
            outline: 2px solid var(--dsh-accent);
            outline-offset: 2px;
        }

        .dsh-group-icon {
            display: inline-flex;
            color: var(--dsh-muted);
        }

        .dsh-group-icon .feather {
            width: 18px;
            height: 18px;
        }

        .dsh-group-text {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 4px 10px;
            min-width: 0;
        }

        .dsh-group-title {
            font-size: 1.02rem;
            font-weight: 700;
        }

        .dsh-group-sub {
            font-size: 0.8rem;
            color: var(--dsh-muted);
        }

        .dsh-group-count {
            margin-left: auto;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--dsh-muted);
            white-space: nowrap;
        }

        .dsh-group-chevron {
            width: 18px;
            height: 18px;
            color: var(--dsh-muted);
            transition: transform 0.15s ease;
        }

        .dsh-group.is-collapsed .dsh-group-chevron {
            transform: rotate(-90deg);
        }

        .dsh-group.is-collapsed .dsh-group-body {
            display: none;
        }

        /* Search shows matches in collapsed groups too */
        .is-searching .dsh-group.is-collapsed .dsh-group-body {
            display: flex;
        }

        .dsh-group.is-collapsed .dsh-group-head {
            margin-bottom: 8px;
        }

        @media (prefers-reduced-motion: reduce) {
            .dsh-group-chevron {
                transition: none;
            }
        }

        .dsh-filter {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .dsh-filter-input {
            position: relative;
        }

        .dsh-filter-input .feather {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--dsh-muted);
            pointer-events: none;
            z-index: 2;
        }

        #dashboard-daterange {
            min-width: 260px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--dsh-line);
            padding: 8px 12px 8px 36px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--dsh-ink-2);
            background: var(--dsh-surface);
            box-shadow: none;
        }

        #dashboard-search {
            min-width: 240px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--dsh-line);
            padding: 8px 12px 8px 36px;
            font-size: 0.875rem;
            color: var(--dsh-ink);
            background: var(--dsh-surface);
            box-shadow: none;
        }

        #dashboard-search:focus {
            border-color: var(--dsh-accent);
            box-shadow: 0 0 0 3px var(--dsh-accent-soft);
        }

        .dsh-search-status {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: -4px 0 14px;
            font-size: 0.82rem;
            color: var(--dsh-muted);
        }

        .dsh-search-status[hidden] {
            display: none;
        }

        .dsh-search-status strong {
            color: var(--dsh-ink);
        }

        .dsh-search-clear {
            border: 0;
            background: none;
            padding: 0;
            color: var(--dsh-accent);
            font-weight: 600;
            cursor: pointer;
        }

        .dsh [data-widget-slot].is-search-hidden {
            display: none;
        }

        .dsh mark.dw-hit {
            background: var(--dw-hit);
            color: var(--dw-hit-ink);
            padding: 0 1px;
            border-radius: 3px;
        }

        .dsh-widgets-empty {
            border: 1px dashed var(--dsh-faint);
            border-radius: var(--dsh-radius);
            background: var(--dsh-surface-2);
            padding: 36px 16px;
        }

        @media (max-width: 575.98px) {
            .dsh-actions,
            .dsh-actions .dsh-btn,
            .dsh-filter,
            .dsh-filter-input,
            #dashboard-search,
            #dashboard-daterange {
                width: 100%;
            }

            .dsh-actions .dsh-btn {
                justify-content: center;
            }

            .dsh-filter .dsh-btn {
                flex: 1 1 0;
                justify-content: center;
            }
        }
    </style>
    @include('dashboard.partials.widget_styles')

    <div class="container-fluid dsh" style="{{ \App\Support\ClinicTheme::cssVars('wt') }}">
        {{-- Pages that redirect home (e.g. HRD self-service without employee data) explain why here --}}
        @foreach (['error' => 'danger', 'warning' => 'warning', 'success' => 'success'] as $flashKey => $flashClass)
            @if (session($flashKey))
                <div class="alert alert-{{ $flashClass }} alert-dismissible fade show" role="alert">
                    {{ session($flashKey) }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif
        @endforeach

        {{-- Header --}}
        <section class="dsh-hero" style="{{ \App\Support\ClinicTheme::cssVars('hero') }}">
            <div class="dsh-hero-deco" aria-hidden="true"></div>
            <div class="dsh-hero-top">
                <div class="dsh-hero-heading">
                    <h1 class="dsh-title">{{ $dashboardGreeting }}, <span class="dsh-title-name">{{ $dashboardDisplayName }}</span></h1>
                    @if ($dashboardPosition)
                        <span class="dsh-chip">{{ $dashboardPosition }}</span>
                    @endif
                </div>
                <div class="dsh-actions">
                    <a href="#" class="dsh-btn js-open-jadwal">
                        <i data-feather="calendar"></i> Jadwal Saya
                        @if ($jadwalUnread > 0)
                            <span class="dsh-btn-count jv-unread" title="Jadwal Anda diubah">{{ $jadwalUnread }}</span>
                        @endif
                    </a>
                    <a href="{{ route('daily-journal.index') }}" class="dsh-btn dsh-btn-primary js-open-journal">
                        <i data-feather="plus"></i> Daily Journal
                    </a>
                </div>
            </div>

            {{-- Shortcuts to the pages the user's roles open most (App\Support\Dashboard\QuickLinks) --}}
            @if (!empty($quickLinks))
                <div class="dsh-quick">
                    <div class="dsh-quick-grid">
                        @foreach ($quickLinks as $quickLink)
                            <a href="{{ $quickLink['url'] }}" class="dsh-quick-item">
                                <span class="dsh-quick-icon"><i data-feather="{{ $quickLink['icon'] }}"></i></span>
                                <span class="dsh-quick-text">
                                    <span class="dsh-quick-title">{{ $quickLink['label'] }}</span>
                                    <span class="dsh-quick-hint">{{ $quickLink['hint'] }}</span>
                                </span>
                                @if ($quickLink['count'] > 0)
                                    <span class="dsh-btn-count" title="Perlu ditindaklanjuti">{{ $quickLink['count'] }}</span>
                                @else
                                    <i data-feather="chevron-right" class="dsh-quick-arrow"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- Widgets per role permission (config/dashboard_widgets.php, Admin Panel > Widget Dashboard) --}}
        <div class="dsh-section-head">
            <div>
                <h2 class="dsh-section-title">Widget</h2>
                <div class="dsh-section-sub">
                    {{ $dashboardWidgets->contains('uses_period', true) ? 'Sesuai akses role Anda. Pilihan periode berlaku untuk widget yang menampilkan rentang tanggal.' : 'Sesuai akses role Anda.' }}
                </div>
            </div>
            @if ($dashboardWidgets->isNotEmpty())
                <div class="dsh-filter">
                    {{-- Keyword search over the loaded widgets (titles + content), client-side --}}
                    <div class="dsh-filter-input">
                        <i data-feather="search"></i>
                        <input type="search" id="dashboard-search" class="form-control" autocomplete="off" placeholder="Cari di widget… ( / )" aria-label="Cari kata kunci di widget">
                    </div>
                    @if ($dashboardWidgets->contains('uses_period', true))
                        <div class="dsh-filter-input">
                            <i data-feather="calendar"></i>
                            <input type="text" id="dashboard-daterange" class="form-control" autocomplete="off" value="{{ $dashboardFormattedRange }}" aria-label="Periode widget">
                        </div>
                        <button type="button" id="dashboard-filter-reset" class="dsh-btn">Reset</button>
                    @endif
                </div>
            @endif
        </div>

        <div id="dashboard-search-status" class="dsh-search-status" role="status" aria-live="polite" hidden></div>

        <div id="dashboard-widgets-container">
            @include('dashboard.partials.widgets_grid', ['dashboardWidgets' => $dashboardWidgets, 'employeePosition' => $employeePosition, 'dashboardFilter' => $dashboardFilter])
        </div>
    </div>

    {{-- "Lihat semua" / "Semua item": sold items of Tindakan / Obat & Produk / Lab per jenis, from dashboard.omset-items --}}
    <div class="modal fade" id="dashboard-items-modal" tabindex="-1" role="dialog" aria-labelledby="dashboard-items-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content dsh dw-modal">
                <div class="modal-header">
                    <h5 class="modal-title dw-title" id="dashboard-items-title">Penjualan per item</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <nav class="dw-tabs" role="tablist">
                        @foreach (\App\Support\Dashboard\Revenue::ITEM_CATEGORIES as $categoryKey)
                            <a href="#" data-items-tab="{{ $categoryKey }}" role="tab">{{ \App\Support\Dashboard\Revenue::CATEGORIES[$categoryKey] }}</a>
                        @endforeach
                    </nav>
                    <div class="dw-search">
                        <i data-feather="search"></i>
                        <input type="search" class="js-items-search" placeholder="Cari item…" aria-label="Cari item">
                    </div>
                    <div class="js-items-body"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Best-seller tables > click an item: totals, sales per month, buyers per wilayah (dashboard.item-detail) --}}
    <div class="modal fade" id="dashboard-item-detail-modal" tabindex="-1" role="dialog" aria-labelledby="dashboard-item-detail-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content dsh dw-modal">
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="gap: 12px; min-width: 0;">
                        {{-- Shown when the detail was opened from the "Lihat semua" list --}}
                        <button type="button" class="dw-more-btn js-item-detail-back" hidden><i data-feather="arrow-left"></i> Kembali ke daftar</button>
                        <h5 class="modal-title dw-title" id="dashboard-item-detail-title">Detail penjualan</h5>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body js-item-detail-body"></div>
            </div>
        </div>
    </div>
@endsection


@section('scripts')
    <script>
        $(function () {
            var container = $('#dashboard-widgets-container');
            var initialStart = moment(@json($dashboardFilter['start_date']), 'YYYY-MM-DD');
            var initialEnd = moment(@json($dashboardFilter['end_date']), 'YYYY-MM-DD');
            var charts = [];

            function rupiah(value) {
                return 'Rp ' + Math.round(value || 0).toLocaleString('id-ID');
            }

            function rupiahShort(value) {
                var abs = Math.abs(value || 0);
                if (abs >= 1e9) return 'Rp ' + (value / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                if (abs >= 1e6) return 'Rp ' + (value / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                if (abs >= 1e3) return 'Rp ' + Math.round(value / 1e3).toLocaleString('id-ID') + ' rb';
                return rupiah(value);
            }

            /*
             * Charts from data-dash-chart JSON: { type: area|line|bar, format: rupiah|number, height,
             * categories: [...], series: [{ name, values, color: '--token', dashed }] }.
             * One y-axis, 2px lines, recessive grid, shared crosshair tooltip with exact values,
             * legend only when there is more than one series.
             */
            // scope: the widget slot(s) whose charts to (re)draw; charts in other widgets are left alone
            function initCharts(scope) {
                charts = charts.filter(function (entry) {
                    if ($.contains(scope[0], entry.el) || !document.body.contains(entry.el)) {
                        entry.chart.destroy();
                        return false;
                    }
                    return true;
                });
                if (!window.ApexCharts) {
                    return;
                }

                // Colors come from the theme tokens, so light and dark each get their own steps
                var css = getComputedStyle(container.closest('.dsh')[0] || document.body);
                var token = function (name, fallback) { return (css.getPropertyValue(name) || '').trim() || fallback; };
                var ink = token('--dsh-muted', '#64748b');

                scope.find('[data-dash-chart]').each(function () {
                    var cfg = $(this).data('dash-chart');
                    var money = cfg.format === 'rupiah';
                    var type = cfg.type || 'area';
                    var series = cfg.series || [{ name: cfg.name, values: cfg.values }];
                    var number = function (v) { return Math.round(v || 0).toLocaleString('id-ID'); };
                    // format 'percent': values are 0–100 (e.g. tingkat hunian); null = no data (future month)
                    var percent = cfg.format === 'percent';
                    var pctText = function (v) { return v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%'; };
                    var valueText = money ? rupiah : (percent ? pctText : number);

                    // Pie: { type: 'pie', labels, values, colors: ['--token', ...] }; the legend is HTML next to it
                    if (type === 'pie') {
                        var pie = new ApexCharts(this, {
                            chart: { type: 'pie', height: cfg.height || 200, fontFamily: 'inherit', animations: { enabled: false }, background: 'transparent' },
                            series: cfg.values,
                            labels: cfg.labels,
                            colors: (cfg.colors || []).map(function (c, i) { return token(c, '#2a78d6'); }),
                            stroke: { width: 2, colors: [token('--dsh-surface', '#ffffff')] },
                            legend: { show: false },
                            dataLabels: {
                                enabled: true,
                                formatter: function (pct) { return pct >= 8 ? Math.round(pct) + '%' : ''; },
                                style: { fontSize: '11px', fontWeight: 600 },
                                dropShadow: { enabled: false }
                            },
                            tooltip: { theme: document.documentElement.classList.contains('theme-dark') ? 'dark' : 'light', y: { formatter: money ? rupiah : number } },
                            states: { hover: { filter: { type: 'none' } } }
                        });
                        pie.render();
                        charts.push({ el: this, chart: pie });
                        return;
                    }

                    var chart = new ApexCharts(this, {
                        chart: { type: type, height: cfg.height || 210, fontFamily: 'inherit', toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false }, background: 'transparent' },
                        series: series.map(function (s) { return { name: s.name, data: s.values }; }),
                        colors: series.map(function (s, i) { return token(s.color || '--dw-series-' + (i + 1), '#2a78d6'); }),
                        stroke: type === 'bar' ? { width: 0 } : { width: 2, curve: 'straight', dashArray: series.map(function (s) { return s.dashed ? 5 : 0; }) },
                        fill: type === 'area'
                            ? { type: 'gradient', gradient: { shadeIntensity: 0, opacityFrom: series.map(function (s) { return s.dashed ? 0 : 0.18; }), opacityTo: 0.02 } }
                            : { opacity: 1 },
                        plotOptions: { bar: { columnWidth: '58%', borderRadius: 4, borderRadiusApplication: 'end' } },
                        // cfg.labels: indexes of the series whose values are written on the chart (e.g. [0])
                        dataLabels: cfg.labels ? {
                            enabled: true,
                            enabledOnSeries: cfg.labels,
                            formatter: function (v) { return v === null || v === undefined ? '' : valueText(v); },
                            offsetY: -6,
                            style: { fontSize: '11px', fontWeight: 600, colors: [token('--dsh-ink', '#1e293b')] },
                            background: { enabled: false },
                            dropShadow: { enabled: false }
                        } : { enabled: false },
                        markers: { size: cfg.labels && type === 'line' ? series.map(function (s, i) { return cfg.labels.indexOf(i) >= 0 ? 4 : 0; }) : 0, hover: { size: 5 } },
                        legend: { show: series.length > 1, position: 'top', horizontalAlign: 'left', fontSize: '12px', labels: { colors: ink }, markers: { width: 10, height: 10, radius: 3 } },
                        grid: { borderColor: token('--dw-grid', '#eef0f3'), xaxis: { lines: { show: false } }, padding: { left: 8, right: 8 } },
                        xaxis: {
                            categories: cfg.categories,
                            tickAmount: type === 'bar' ? undefined : Math.min(7, cfg.categories.length),
                            labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: ink, fontSize: '11px' } },
                            axisBorder: { color: token('--dsh-line', '#e2e8f0') },
                            axisTicks: { show: false },
                            tooltip: { enabled: false },
                            crosshairs: { stroke: { color: token('--dsh-faint', '#94a3b8'), width: 1, dashArray: 0 } }
                        },
                        yaxis: percent
                            ? { min: 0, max: 100, tickAmount: 5, labels: { formatter: function (v) { return Math.round(v) + '%'; }, style: { colors: ink, fontSize: '11px' } } }
                            : { min: 0, forceNiceScale: true, labels: { formatter: money ? rupiahShort : number, style: { colors: ink, fontSize: '11px' } } },
                        tooltip: { theme: document.documentElement.classList.contains('theme-dark') ? 'dark' : 'light', shared: true, intersect: false, y: { formatter: valueText } }
                    });
                    chart.render();
                    charts.push({ el: this, chart: chart });
                });
            }

            // Buku Menu: three server-side tables behind tabs, one search box for whichever tab is open
            function initBukuMenu(scope) {
                if (!$.fn.DataTable) {
                    return;
                }

                // A failed load (e.g. expired session) shows a message in the table, not a browser alert()
                $.fn.dataTable.ext.errMode = 'none';

                scope.find('[data-dash-buku-menu]').each(function () {
                    var box = $(this);
                    var tables = {};
                    var current = 'obat';
                    var timer = null;
                    var base = {
                        processing: true, serverSide: true, dom: 'rtip', pageLength: 6, lengthChange: false, autoWidth: false,
                        order: [[0, 'asc']],
                        language: {
                            processing: 'Memuat…', zeroRecords: 'Tidak ditemukan', infoEmpty: 'Tidak ada data', infoFiltered: '',
                            info: '_START_–_END_ dari _TOTAL_', paginate: { previous: '‹', next: '›' }
                        }
                    };
                    var columns = {
                        obat: [
                            { data: 'nama', name: 'nama' },
                            { data: 'satuan', name: 'satuan' },
                            { data: 'total_stok', name: 'total_stok', searchable: false, className: 'dw-num' },
                            { data: 'harga_nonfornas', name: 'harga_nonfornas', searchable: false, className: 'dw-num' }
                        ],
                        tindakan: [
                            { data: 'nama', name: 'nama' },
                            { data: 'jenis_harga', name: 'jenis_harga', orderable: false, searchable: false },
                            { data: 'list_harga', name: 'list_harga', orderable: false, searchable: false }
                        ],
                        lab: [
                            { data: 'nama', name: 'nama' },
                            { data: 'kategori', name: 'kategori', orderable: false, searchable: false },
                            { data: 'harga', name: 'harga', orderable: false, searchable: false }
                        ]
                    };

                    function table(key) {
                        if (!tables[key]) {
                            var el = box.find('[data-bm-table="' + key + '"]');
                            el.on('error.dt', function () {
                                el.find('tbody').html('<tr><td colspan="' + columns[key].length + '" class="text-center text-muted">Data gagal dimuat. Muat ulang halaman.</td></tr>');
                            });
                            tables[key] = el.DataTable($.extend({}, base, {
                                ajax: box.data(key + '-url'),
                                columns: columns[key]
                            }));
                        }
                        return tables[key];
                    }

                    table('obat');

                    box.on('click', '[data-bm-tab]', function (e) {
                        e.preventDefault();
                        current = $(this).data('bm-tab');
                        box.find('[data-bm-tab]').removeClass('active');
                        $(this).addClass('active');
                        box.find('[data-bm-pane]').attr('hidden', true);
                        box.find('[data-bm-pane="' + current + '"]').attr('hidden', false);
                        table(current).search(box.find('.js-bm-search').val()).draw();
                    });

                    box.on('input', '.js-bm-search', function () {
                        var value = this.value;
                        clearTimeout(timer);
                        timer = setTimeout(function () { table(current).search(value).draw(); }, 300);
                    });
                });
            }

            function initWidgets(scope) {
                initCharts(scope);
                initBukuMenu(scope);
                if (window.feather) {
                    window.feather.replace();
                }
            }

            // Widget-level options (clinic select, Saya/Tim switch, ...) travel with every reload of that widget
            function collectWidgetFilters(scope) {
                var params = {};
                scope.find('[data-dashboard-filter-input]').each(function () {
                    var input = $(this);
                    var name = input.attr('name');
                    if (!name || input.is(':disabled') || (input.is(':radio, :checkbox') && !input.is(':checked'))) {
                        return;
                    }
                    params[name] = input.val();
                });
                return params;
            }

            function activeRange() {
                var picker = $('#dashboard-daterange').data('daterangepicker');
                return picker
                    ? { start: picker.startDate.clone(), end: picker.endDate.clone() }
                    : { start: initialStart.clone(), end: initialEnd.clone() };
            }

            function showRange(start, end) {
                $('#dashboard-daterange').val(start.format('DD MMM YYYY') + ' - ' + end.format('DD MMM YYYY'));
            }

            /*
             * Each widget loads on its own (dashboard.widget), a few at a time, so the page shows at once
             * and a slow widget only delays itself. A newer request for a slot supersedes an older one.
             */
            var MAX_PARALLEL = 4;
            var queue = [];
            var running = 0;
            var queuing = false;

            function loadWidget(slot) {
                var range = activeRange();
                var ticket = (slot.data('ticket') || 0) + 1;
                slot.data('ticket', ticket).data('stale', false).addClass('is-loading').attr('aria-busy', 'true');

                var xhr = $.ajax({
                    url: slot.data('widget-url'),
                    type: 'GET',
                    data: $.extend(collectWidgetFilters(slot), {
                        start_date: range.start.format('YYYY-MM-DD'),
                        end_date: range.end.format('YYYY-MM-DD')
                    }),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).done(function (response) {
                    if (slot.data('ticket') !== ticket) {
                        return;
                    }
                    slot.html(response.html || '');
                    initWidgets(slot);
                    applySearch(slot);
                }).fail(function (xhr) {
                    if (slot.data('ticket') !== ticket || xhr.statusText === 'abort') {
                        return;
                    }
                    // Session gone: the whole page has to go back to login
                    if (xhr.status === 401 || xhr.status === 419) {
                        window.location.reload();
                        return;
                    }
                    slot.find('.dw-body').html(
                        '<div class="dsh-empty"><div class="dsh-empty-title">Widget gagal dimuat</div>' +
                        '<p class="dsh-empty-text"><a href="#" class="js-widget-retry">Coba lagi</a></p></div>'
                    );
                }).always(function () {
                    if (slot.data('ticket') === ticket) {
                        slot.removeClass('is-loading').removeAttr('aria-busy');
                    }
                });

                slot.data('xhr', xhr);
                return xhr;
            }

            /*
             * A widget in a group that the group filter hides or that is collapsed is not fetched yet: it is
             * marked stale and loads when its group is shown (or when a search needs its content), so the
             * widgets on screen are not queued behind ones nobody is looking at.
             */
            function isSlotShown(slot) {
                var group = slot.closest('[data-widget-group]');
                return !group.length || container.hasClass('is-searching') || !group.is('.is-filter-hidden, .is-collapsed');
            }

            function loadStaleWidgets(scope) {
                queueWidgets(scope.find('[data-widget-slot]').filter(function () { return $(this).data('stale') === true; }));
            }

            function pump() {
                if (queuing) {
                    return;
                }
                while (running < MAX_PARALLEL && queue.length) {
                    running++;
                    loadWidget(queue.shift()).always(function () {
                        running--;
                        pump();
                    });
                }
            }

            function queueWidgets(slots) {
                // An abort below frees a place right away: hold the queue until every slot is re-queued, so it
                // does not start (and then abort) the old requests one by one
                queuing = true;
                slots.each(function () {
                    var slot = $(this);
                    if (!slot.data('widget-url')) {
                        return;
                    }
                    queue = queue.filter(function (queued) { return queued[0] !== slot[0]; });
                    // A request still running for this slot is superseded: drop it now, so it frees its place in
                    // the queue instead of finishing for a result nobody uses (e.g. the previous date range)
                    var inFlight = slot.data('xhr');
                    if (inFlight && inFlight.readyState !== 4) {
                        inFlight.abort();
                    }
                    if (!isSlotShown(slot)) {
                        // Hidden group: load later, when the group is shown
                        slot.data('stale', true);
                        return;
                    }
                    queue.push(slot);
                });
                queuing = false;
                pump();
            }

            // The date range only matters to widgets that use the period
            function reloadPeriodWidgets() {
                queueWidgets(container.find('[data-widget-slot][data-uses-period="1"]'));
            }

            if ($.fn.daterangepicker && $('#dashboard-daterange').length) {
                $('#dashboard-daterange').daterangepicker({
                    autoUpdateInput: false,
                    startDate: initialStart,
                    endDate: initialEnd,
                    opens: 'left',
                    locale: { format: 'DD MMM YYYY', applyLabel: 'Pilih', cancelLabel: 'Batal', customRangeLabel: 'Pilih tanggal' },
                    ranges: {
                        'Hari ini': [moment(), moment()],
                        'Kemarin': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        '7 hari terakhir': [moment().subtract(6, 'days'), moment()],
                        '30 hari terakhir': [moment().subtract(29, 'days'), moment()],
                        'Bulan ini': [moment().startOf('month'), moment()],
                        'Bulan lalu': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                        'Tahun ini': [moment().startOf('year'), moment()]
                    }
                });

                // Picking a range applies it right away
                $('#dashboard-daterange').on('apply.daterangepicker', function (ev, picker) {
                    showRange(picker.startDate, picker.endDate);
                    reloadPeriodWidgets();
                });
            }

            $('#dashboard-filter-reset').on('click', function () {
                var picker = $('#dashboard-daterange').data('daterangepicker');
                if (picker) {
                    picker.setStartDate(moment().startOf('month'));
                    picker.setEndDate(moment());
                }
                var range = activeRange();
                showRange(range.start, range.end);
                reloadPeriodWidgets();
            });

            // A widget's own option (clinic, Saya/Tim, ...) reloads just that widget
            $(document).on('change', '#dashboard-widgets-container [data-dashboard-filter-input]', function () {
                queueWidgets($(this).closest('[data-widget-slot]'));
            });

            $(document).on('click', '#dashboard-widgets-container .js-widget-retry', function (e) {
                e.preventDefault();
                queueWidgets($(this).closest('[data-widget-slot]'));
            });

            // The theme toggle flips html.theme-dark: redraw charts with the other theme's colors
            if (window.MutationObserver) {
                var isDarkTheme = document.documentElement.classList.contains('theme-dark');
                new MutationObserver(function () {
                    var nowDark = document.documentElement.classList.contains('theme-dark');
                    if (nowDark !== isDarkTheme) {
                        isDarkTheme = nowDark;
                        initCharts(container);
                    }
                }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            }

            // Sumber Omset > "Lihat semua": every item of a category for the widget's period (and clinic), with search and sorting
            var itemsModal = $('#dashboard-items-modal');
            var itemsUrl = null;
            var itemsRequest = null;
            var itemsKlinik = null; // set when opened from a clinic's section: the list is that clinic's only
            var itemsView = 'list'; // Daftar / Per bulan / Per wilayah / Per usia, kept when switching tabs
            var itemsJenis = 'all'; // jenis filter (tindakan medis / vaksin / … ); falls back to "all" on a tab without it

            // Jenis filter: the analysis panes have one block per jenis; in Daftar the other jenis groups hide
            function showItemsJenis(key) {
                if (!itemsModal.find('[data-items-jenis="' + key + '"]').length) {
                    key = 'all';
                }
                itemsJenis = key;
                itemsModal.find('[data-items-jenis]').each(function () {
                    var active = $(this).data('items-jenis') === key;
                    $(this).toggleClass('is-active', active).attr('aria-pressed', active ? 'true' : 'false');
                });
                itemsModal.find('[data-items-jenis-pane]').each(function () {
                    $(this).prop('hidden', String($(this).data('items-jenis-pane')) !== key);
                });
                // "Belum ada vaksin terjual …" lines of jenis without sales
                itemsModal.find('[data-jenis-only]').each(function () {
                    $(this).prop('hidden', String($(this).data('jenis-only')) !== key);
                });
                itemsModal.find('[data-items-group], [data-items-group-table]').each(function () {
                    var jenis = String($(this).data('jenis') || '');
                    $(this).toggleClass('is-jenis-hidden', key !== 'all' && jenis !== '' && jenis !== key);
                });
                // Charts / widths of panes that were hidden
                window.dispatchEvent(new Event('resize'));
            }

            // Show one view of the list; the item search box serves Daftar and Per bulan (Per wilayah has its own)
            function showItemsView(view) {
                var panes = itemsModal.find('[data-items-view-pane]');
                if (!panes.filter('[data-items-view-pane="' + view + '"]').length) {
                    view = 'list';
                }
                itemsView = view;
                panes.each(function () {
                    $(this).prop('hidden', $(this).data('items-view-pane') !== view);
                });
                itemsModal.find('[data-items-view]').each(function () {
                    var active = $(this).data('items-view') === view;
                    $(this).toggleClass('is-active', active).attr('aria-pressed', active ? 'true' : 'false');
                });
                itemsModal.find('.js-items-search').closest('.dw-search').toggle(view === 'list' || view === 'month');
            }

            function loadItems(category) {
                itemsModal.find('[data-items-tab]').removeClass('active').filter('[data-items-tab="' + category + '"]').addClass('active');
                var body = itemsModal.find('.js-items-body').html('<div class="dw-note mt-0">Memuat…</div>');
                if (itemsRequest) {
                    itemsRequest.abort();
                }
                itemsRequest = $.get(itemsUrl, { category: category, klinik_id: itemsKlinik || '' }).done(function (response) {
                    body.html(response.html || '');
                    body.find('[data-dash-items-table]').each(function () {
                        $(this).find('thead th').each(function (i) {
                            $(this).attr('data-sort-col', i);
                        });
                    });
                    showItemsView(itemsView);
                    showItemsJenis(itemsJenis);
                    filterItems();
                    if (window.feather) {
                        window.feather.replace();
                    }
                }).fail(function (xhr) {
                    if (xhr.statusText !== 'abort') {
                        body.html('<div class="dw-note mt-0">Data gagal dimuat.</div>');
                    }
                });
            }

            function filterItems() {
                var term = (itemsModal.find('.js-items-search').val() || '').toLowerCase();
                itemsModal.find('[data-dash-items-table] tbody tr').each(function () {
                    $(this).toggle($(this).children().eq(1).text().toLowerCase().indexOf(term) !== -1);
                });
                // A jenis group (heading + table) without a match disappears while searching
                itemsModal.find('[data-items-group-table]').each(function () {
                    var any = $(this).find('tbody tr').filter(function () { return this.style.display !== 'none'; }).length > 0;
                    $(this).toggle(any).prev('[data-items-group]').toggle(any);
                });
            }

            /*
             * Item Terlaris tables (partials/item_bars): a click on "Jumlah" or "Omset" sorts every table of that
             * widget by it (highest first), shows the first data-rank-limit rows and renumbers them. Rows hold
             * the top items by both measures, so either order shows the real top N.
             */
            // Generic widget tabs (data-dash-tabs > [data-dash-tab] + [data-dash-pane]); charts drawn in a hidden
            // pane have no width, so a resize makes ApexCharts redraw them at their real size
            $(document).on('click', '#dashboard-widgets-container [data-dash-tabs] [data-dash-tab]', function (e) {
                e.preventDefault();
                var box = $(this).closest('[data-dash-tabs]');
                var key = $(this).data('dash-tab');
                box.find('[data-dash-tab]').removeClass('active');
                $(this).addClass('active');
                box.find('[data-dash-pane]').attr('hidden', true);
                box.find('[data-dash-pane="' + key + '"]').attr('hidden', false);
                window.dispatchEvent(new Event('resize'));
            });

            $(document).on('click', '#dashboard-widgets-container [data-rank-sort]', function () {
                var key = $(this).data('rank-sort');
                $(this).closest('[data-widget-slot]').find('table.dw-rank').each(function () {
                    var table = $(this);
                    var limit = parseInt(table.data('rank-limit'), 10) || 5;
                    var body = table.children('tbody');
                    var rows = body.children('tr').get().sort(function (a, b) {
                        return (parseFloat($(b).data(key)) || 0) - (parseFloat($(a).data(key)) || 0)
                            || (parseFloat($(b).data('total')) || 0) - (parseFloat($(a).data('total')) || 0);
                    });
                    $.each(rows, function (i, row) {
                        $(row).prop('hidden', i >= limit).children('.dw-rank-no').text(i + 1);
                        body.append(row);
                    });
                    table.find('[data-rank-sort]').each(function () {
                        var active = $(this).data('rank-sort') === key;
                        $(this).toggleClass('is-sorted', active).attr('aria-pressed', active ? 'true' : 'false')
                            .find('.dw-rank-arrow').text(active ? '↓' : '');
                    });
                });
            });

            /*
             * Statistik Pasien › Sebaran wilayah: the level buttons and the search box work in the browser only,
             * so the patient stats above are never reloaded. Without a search each table shows its top rows
             * (data-wilayah-top); with one it shows every row whose area or parent areas contain the text.
             */
            function applyWilayah(box) {
                var top = parseInt(box.data('wilayah-top'), 10) || 10;
                var term = $.trim(box.find('[data-wilayah-search]').val() || '').toLowerCase();
                var level = box.find('[data-wilayah-level].is-active').data('wilayah-level');
                var sort = box.data('wilayah-sort-by') || 'count';
                box.find('[data-wilayah-pane]').each(function () {
                    var pane = $(this);
                    var active = pane.data('wilayah-pane') === level;
                    pane.prop('hidden', !active);
                    if (!active) {
                        return;
                    }
                    // Order by the chosen column (Pasien / Omset), highest first; ties by the other one
                    var body = pane.find('tbody');
                    var other = sort === 'count' ? 'revenue' : 'count';
                    $.each(body.children('tr[data-wilayah-row]').get().sort(function (a, b) {
                        return (parseFloat($(b).data(sort)) || 0) - (parseFloat($(a).data(sort)) || 0)
                            || (parseFloat($(b).data(other)) || 0) - (parseFloat($(a).data(other)) || 0);
                    }), function (i, row) { body.append(row); });

                    var shown = 0;
                    pane.find('tr[data-wilayah-row]').each(function () {
                        var row = $(this);
                        var show = term ? String(row.data('wilayah-row')).indexOf(term) !== -1 : shown < top;
                        row.prop('hidden', !show);
                        if (show) {
                            shown++;
                            row.children('.dw-rank-no').text(shown);
                        }
                    });
                    var info = pane.find('[data-wilayah-info]');
                    var total = parseInt(info.data('total'), 10) || 0;
                    var label = box.find('[data-wilayah-level].is-active').text().toLowerCase();
                    info.text(term
                        ? (shown ? shown + ' ' + label + ' cocok dengan "' + term + '"' : 'Tidak ada ' + label + ' yang cocok dengan "' + term + '"')
                        : (total > top ? '+' + (total - top) + ' ' + label + ' lain · ketik di kotak cari untuk melihatnya' : ''));
                });
            }

            $(document).on('click', '[data-wilayah] [data-wilayah-level]', function () {
                var box = $(this).closest('[data-wilayah]');
                box.find('[data-wilayah-level]').removeClass('is-active').attr('aria-pressed', 'false');
                $(this).addClass('is-active').attr('aria-pressed', 'true');
                applyWilayah(box);
            });

            // Pasien / Omset headers: one order for every clinic's table and every level
            $(document).on('click', '[data-wilayah] [data-wilayah-sort]', function () {
                var box = $(this).closest('[data-wilayah]');
                var key = $(this).data('wilayah-sort');
                box.data('wilayah-sort-by', key);
                box.find('[data-wilayah-sort]').each(function () {
                    var active = $(this).data('wilayah-sort') === key;
                    $(this).toggleClass('is-sorted', active).attr('aria-pressed', active ? 'true' : 'false')
                        .find('.dw-rank-arrow').text(active ? '↓' : '');
                });
                applyWilayah(box);
            });

            var wilayahTimer = null;
            $(document).on('input search', '[data-wilayah] [data-wilayah-search]', function () {
                var box = $(this).closest('[data-wilayah]');
                clearTimeout(wilayahTimer);
                wilayahTimer = setTimeout(function () { applyWilayah(box); }, 150);
            });

            /*
             * Best-seller tables and the "Lihat semua" list: a click (or Enter) on an item row opens the detail
             * modal for that item in that clinic and period (table data-item-detail = URL with the period).
             * From the list, the list modal closes first (Bootstrap does not stack modals) and "Kembali ke
             * daftar" brings it back as it was (tab, search, sort).
             */
            var detailModal = $('#dashboard-item-detail-modal');
            var detailRequest = null;
            var detailFromList = false;

            function openItemDetail(row, fromList) {
                var table = row.closest('table[data-item-detail]');
                var name = row.data('item-name');
                if (!table.length || !name) {
                    return;
                }
                detailFromList = !!fromList;
                detailModal.find('.js-item-detail-back').prop('hidden', !detailFromList);
                var body = detailModal.find('.js-item-detail-body').html('<div class="dw-note mt-0">Memuat…</div>');
                detailModal.find('.modal-title').text(String(name));
                if (detailFromList && itemsModal.hasClass('show')) {
                    itemsModal.one('hidden.bs.modal', function () { detailModal.modal('show'); }).modal('hide');
                } else {
                    detailModal.modal('show');
                }
                if (detailRequest) {
                    detailRequest.abort();
                }
                detailRequest = $.get(table.data('item-detail'), {
                    category: table.data('category'),
                    klinik_id: table.data('klinik') || '',
                    name: name
                }).done(function (response) {
                    body.html(response.html || '');
                    if (window.feather) {
                        window.feather.replace();
                    }
                    // Draw the chart once the modal is visible, so it gets its real width
                    if (detailModal.hasClass('show')) {
                        initCharts(body);
                    } else {
                        detailModal.one('shown.bs.modal', function () { initCharts(body); });
                    }
                }).fail(function (xhr) {
                    if (xhr.statusText !== 'abort') {
                        body.html('<div class="dw-note mt-0">Data gagal dimuat.</div>');
                    }
                });
            }

            $(document).on('click', '#dashboard-widgets-container table[data-item-detail] tbody tr', function () {
                openItemDetail($(this));
            });

            $(document).on('keydown', '#dashboard-widgets-container table[data-item-detail] tbody tr', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openItemDetail($(this));
                }
            });

            /*
             * Sortable tables in the detail modals (table[data-sort-table]): a header button [data-sort-key] sorts
             * that table by the rows' data-<key>, largest first; key "order" (Bulan / Usia) puts the original order
             * back. The # column (.dw-rank-no) is renumbered.
             */
            $(document).on('click', 'table[data-sort-table] thead [data-sort-key]', function () {
                var table = $(this).closest('table');
                var key = String($(this).data('sort-key'));
                var body = table.children('tbody');
                var value = function (row) { return parseFloat($(row).data(key)) || 0; };
                var rows = body.children('tr').get().sort(function (a, b) {
                    return key === 'order' ? value(a) - value(b) : value(b) - value(a) || $(a).data('order') - $(b).data('order');
                });
                $.each(rows, function (i, row) {
                    $(row).children('.dw-rank-no').text(i + 1);
                    body.append(row);
                });
                table.find('thead [data-sort-key]').each(function () {
                    var active = String($(this).data('sort-key')) === key;
                    $(this).toggleClass('is-sorted', active).attr('aria-pressed', active ? 'true' : 'false')
                        .find('.dw-rank-arrow').text(active && key !== 'order' ? '↓' : '');
                });
            });

            // Kinerja Dokter: a click (or Enter) on a doctor opens the doctor detail in the same modal
            function openDokterDetail(row) {
                var table = row.closest('table[data-dokter-detail]');
                var id = row.data('dokter-id');
                if (!table.length || !id) {
                    return;
                }
                detailFromList = false;
                detailModal.find('.js-item-detail-back').prop('hidden', true);
                var body = detailModal.find('.js-item-detail-body').html('<div class="dw-note mt-0">Memuat…</div>');
                detailModal.find('.modal-title').text(row.find('.dw-dokter-name').text() || 'Dokter');
                detailModal.modal('show');
                if (detailRequest) {
                    detailRequest.abort();
                }
                detailRequest = $.get(table.data('dokter-detail'), { dokter_id: id }).done(function (response) {
                    body.html(response.html || '');
                    if (window.feather) {
                        window.feather.replace();
                    }
                    if (detailModal.hasClass('show')) {
                        initCharts(body);
                    } else {
                        detailModal.one('shown.bs.modal', function () { initCharts(body); });
                    }
                }).fail(function (xhr) {
                    if (xhr.statusText !== 'abort') {
                        body.html('<div class="dw-note mt-0">Data gagal dimuat.</div>');
                    }
                });
            }

            $(document).on('click', '#dashboard-widgets-container table[data-dokter-detail] tbody tr', function () {
                openDokterDetail($(this));
            });

            $(document).on('keydown', '#dashboard-widgets-container table[data-dokter-detail] tbody tr', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openDokterDetail($(this));
                }
            });

            /*
             * Kinerja Dokter > "Head to head": 2–3 doctors side by side in the same modal. Changing a doctor,
             * adding a third or going back to two reloads the comparison with the doctors in column order.
             */
            var compareUrl = null;

            function loadDokterCompare(ids) {
                detailFromList = false;
                detailModal.find('.js-item-detail-back').prop('hidden', true);
                detailModal.find('.modal-title').text('Head to head dokter');
                var body = detailModal.find('.js-item-detail-body');
                body.find('.dw-compare').css('opacity', 0.5);
                if (!body.find('.dw-compare').length) {
                    body.html('<div class="dw-note mt-0">Memuat…</div>');
                }
                if (!detailModal.hasClass('show')) {
                    detailModal.modal('show');
                }
                if (detailRequest) {
                    detailRequest.abort();
                }
                detailRequest = $.get(compareUrl, { ids: ids }).done(function (response) {
                    body.html(response.html || '');
                    if (window.feather) {
                        window.feather.replace();
                    }
                    if (detailModal.hasClass('show')) {
                        initCharts(body);
                    } else {
                        detailModal.one('shown.bs.modal', function () { initCharts(body); });
                    }
                }).fail(function (xhr) {
                    if (xhr.statusText !== 'abort') {
                        body.html('<div class="dw-note mt-0">' + (xhr.status === 422 ? 'Pilih minimal 2 dokter yang berbeda.' : 'Data gagal dimuat.') + '</div>');
                    }
                });
            }

            function compareIds() {
                return detailModal.find('[data-dokter-compare-select]').map(function () { return $(this).val(); }).get();
            }

            $(document).on('click', '#dashboard-widgets-container [data-dokter-compare]', function () {
                compareUrl = $(this).data('dokter-compare');
                detailModal.find('.js-item-detail-body').empty();
                loadDokterCompare(String($(this).data('ids')).split(','));
            });

            detailModal.on('change', '[data-dokter-compare-select]', function () {
                loadDokterCompare(compareIds());
            });

            // Third column: the first doctor in the list that is not compared yet
            detailModal.on('click', '[data-dokter-compare-add]', function () {
                var ids = compareIds();
                var next = detailModal.find('[data-dokter-compare-select]').first().find('option').filter(function () {
                    return ids.indexOf($(this).val()) === -1;
                }).first().val();
                if (next) {
                    loadDokterCompare(ids.concat([next]));
                }
            });

            detailModal.on('click', '[data-dokter-compare-remove]', function () {
                loadDokterCompare(compareIds().slice(0, 2));
            });

            // Rows of the "Lihat semua" list
            itemsModal.on('click', 'table[data-item-detail] tbody tr', function () {
                openItemDetail($(this), true);
            });

            itemsModal.on('keydown', 'table[data-item-detail] tbody tr', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openItemDetail($(this), true);
                }
            });

            detailModal.on('click', '.js-item-detail-back', function () {
                detailModal.one('hidden.bs.modal', function () { itemsModal.modal('show'); }).modal('hide');
            });

            $(document).on('click', '#dashboard-widgets-container [data-dash-items]', function () {
                itemsUrl = $(this).data('dash-items');
                itemsKlinik = $(this).data('klinik') || null;
                itemsView = 'list';
                itemsJenis = 'all';
                itemsModal.find('.js-items-search').val('');
                loadItems($(this).data('category'));
                itemsModal.modal('show');
            });

            itemsModal.on('click', '[data-items-tab]', function (e) {
                e.preventDefault();
                loadItems($(this).data('items-tab'));
            });

            itemsModal.on('input', '.js-items-search', filterItems);

            itemsModal.on('click', '[data-items-view]', function () {
                showItemsView($(this).data('items-view'));
            });

            itemsModal.on('click', '[data-items-jenis]', function () {
                showItemsJenis(String($(this).data('items-jenis')));
            });

            // Text columns sort A–Z, number columns (data-order) largest first; clicking again reverses
            itemsModal.on('click', '[data-sort-col]', function () {
                var th = $(this);
                var col = +th.data('sort-col');
                var desc = th.hasClass('is-sorted') ? !th.data('desc') : col > 1;
                var tbody = th.closest('table').find('tbody');
                var key = function (row) {
                    var cell = $(row).children().eq(col);
                    var order = cell.attr('data-order');
                    return order !== undefined ? parseFloat(order) : cell.text().trim().toLowerCase();
                };
                var rows = tbody.children('tr').get().sort(function (a, b) {
                    var x = key(a), y = key(b);
                    return (x < y ? -1 : x > y ? 1 : 0) * (desc ? -1 : 1);
                });
                th.siblings().removeClass('is-sorted');
                th.addClass('is-sorted').data('desc', desc);
                tbody.append(rows);
            });

            /*
             * Keyword search: a widget stays visible when its title or content contains every word typed,
             * and the matches are highlighted. It works on what is loaded and runs again on each widget as it
             * (re)loads; a widget still loading stays visible until its content is in.
             */
            var searchInput = $('#dashboard-search');
            var searchStatus = $('#dashboard-search-status');
            var SKIP_TAGS = /^(SCRIPT|STYLE|SVG|INPUT|SELECT|TEXTAREA|OPTION|MARK)$/i;

            function searchTerms() {
                return (searchInput.val() || '').toLowerCase().split(/\s+/).filter(Boolean);
            }

            function escapeRegex(text) {
                return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            }

            function clearHighlights(scope) {
                scope.find('mark.dw-hit').each(function () {
                    var parent = this.parentNode;
                    parent.replaceChild(document.createTextNode(this.textContent), this);
                    parent.normalize();
                });
            }

            // Wraps every match in <mark>; source is a pattern like "(foo|bar)"
            function highlight(root, source) {
                var test = new RegExp(source, 'i');
                var split = new RegExp(source, 'gi');
                var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
                    acceptNode: function (node) {
                        for (var el = node.parentNode; el && el !== root; el = el.parentNode) {
                            if (SKIP_TAGS.test(el.nodeName) || el.hasAttribute('data-dash-chart')) {
                                return NodeFilter.FILTER_REJECT;
                            }
                        }
                        return test.test(node.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
                    }
                });
                var nodes = [];
                while (walker.nextNode()) {
                    nodes.push(walker.currentNode);
                }
                nodes.forEach(function (node) {
                    var frag = document.createDocumentFragment();
                    // split() with a capture group puts the matches at the odd indexes
                    node.nodeValue.split(split).forEach(function (part, i) {
                        if (!part) return;
                        if (i % 2) {
                            var mark = document.createElement('mark');
                            mark.className = 'dw-hit';
                            mark.textContent = part;
                            frag.appendChild(mark);
                        } else {
                            frag.appendChild(document.createTextNode(part));
                        }
                    });
                    node.parentNode.replaceChild(frag, node);
                });
            }

            function slotText(slot) {
                var clone = slot.find('.dw').first().clone();
                clone.find('script, style, svg, select, [data-dash-chart]').remove();
                return clone.text().replace(/\s+/g, ' ').toLowerCase();
            }

            function isLoadingSlot(slot) {
                return slot.find('.dw-skeleton').length > 0;
            }

            function applySearch(slots) {
                var terms = searchTerms();
                var source = '(' + terms.map(escapeRegex).join('|') + ')';
                slots.each(function () {
                    var slot = $(this);
                    clearHighlights(slot);
                    if (!terms.length || isLoadingSlot(slot)) {
                        slot.removeClass('is-search-hidden');
                        return;
                    }
                    var text = slotText(slot);
                    var match = terms.every(function (term) { return text.indexOf(term) !== -1; });
                    slot.toggleClass('is-search-hidden', !match);
                    if (match) {
                        highlight(slot[0], source);
                    }
                });
                updateGroupsForSearch(terms);
                updateSearchStatus(terms);
            }

            // While searching: groups without a matching widget hide, collapsed groups open to show their matches
            function updateGroupsForSearch(terms) {
                container.toggleClass('is-searching', terms.length > 0);
                if (terms.length) {
                    // A search looks inside every group: fetch the widgets of hidden groups too
                    loadStaleWidgets(container);
                }
                container.find('[data-widget-group]').each(function () {
                    var group = $(this);
                    var empty = terms.length > 0 && !group.find('[data-widget-slot]').not('.is-search-hidden').length;
                    group.toggleClass('is-search-hidden', empty);
                    container.find('[data-group-filter="' + group.data('widget-group') + '"]').toggleClass('is-search-hidden', empty);
                });
            }

            function updateSearchStatus(terms) {
                if (!terms.length) {
                    searchStatus.attr('hidden', true).empty();
                    return;
                }
                // Only the groups the group filter shows count
                var slots = container.find('[data-widget-group]').not('.is-filter-hidden').find('[data-widget-slot]');
                var loading = slots.filter(function () { return isLoadingSlot($(this)); }).length;
                var shown = slots.not('.is-search-hidden').length - loading;
                var keyword = '"' + $('<span>').text(searchInput.val().trim()).html() + '"';
                var text = shown
                    ? '<strong>' + shown + '</strong> widget cocok dengan ' + keyword
                    : 'Tidak ada widget yang cocok dengan ' + keyword;
                if (loading) {
                    text += ' · ' + loading + ' widget masih dimuat';
                }
                searchStatus.html(text + ' <button type="button" class="dsh-search-clear">Hapus pencarian</button>').removeAttr('hidden');
            }

            var searchTimer = null;
            searchInput.on('input search', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    applySearch(container.find('[data-widget-slot]'));
                    // Charts in widgets that were hidden need their size recomputed
                    window.dispatchEvent(new Event('resize'));
                }, 200);
            });

            searchInput.on('keydown', function (e) {
                if (e.key === 'Escape') {
                    searchInput.val('').trigger('input');
                }
            });

            searchStatus.on('click', '.dsh-search-clear', function () {
                searchInput.val('').trigger('input').focus();
            });

            // "/" anywhere on the page (outside a field) jumps to the search box
            $(document).on('keydown', function (e) {
                if (e.key === '/' && searchInput.length && !$(e.target).is('input, textarea, select, [contenteditable]')) {
                    e.preventDefault();
                    searchInput.focus();
                }
            });

            /*
             * Widget groups: a click on the group heading collapses / opens it; the collapsed groups are
             * remembered in this browser. A jump link opens its group before scrolling to it.
             */
            var GROUPS_KEY = 'dashboard.collapsedGroups';
            var collapsedGroups = [];
            try { collapsedGroups = JSON.parse(localStorage.getItem(GROUPS_KEY) || '[]') || []; } catch (e) {}

            function setGroupCollapsed(group, collapsed) {
                var key = group.data('widget-group');
                group.toggleClass('is-collapsed', collapsed)
                    .children('[data-group-toggle]').attr('aria-expanded', collapsed ? 'false' : 'true');
                collapsedGroups = collapsedGroups.filter(function (k) { return k !== key; });
                if (collapsed) {
                    collapsedGroups.push(key);
                }
                try { localStorage.setItem(GROUPS_KEY, JSON.stringify(collapsedGroups)); } catch (e) {}
                if (!collapsed) {
                    loadStaleWidgets(group);
                    // Charts drawn while the group was hidden need their size recomputed
                    window.dispatchEvent(new Event('resize'));
                }
            }

            container.find('[data-widget-group]').each(function () {
                if (collapsedGroups.indexOf($(this).data('widget-group')) !== -1) {
                    $(this).addClass('is-collapsed').children('[data-group-toggle]').attr('aria-expanded', 'false');
                }
            });

            container.on('click', '[data-group-toggle]', function () {
                var group = $(this).closest('[data-widget-group]');
                setGroupCollapsed(group, !group.hasClass('is-collapsed'));
            });

            /*
             * Group filter: "all" shows every group, a group key shows only that group (opened if it was
             * collapsed). Remembered in this browser; a saved group the user no longer has falls back to "all".
             */
            var FILTER_KEY = 'dashboard.groupFilter';

            function setGroupFilter(key, remember) {
                if (key !== 'all' && !container.find('[data-widget-group="' + key + '"]').length) {
                    key = 'all';
                }
                container.find('[data-group-filter]').each(function () {
                    var active = $(this).data('group-filter') === key;
                    $(this).toggleClass('is-active', active).attr('aria-pressed', active ? 'true' : 'false');
                });
                container.find('[data-widget-group]').each(function () {
                    var group = $(this);
                    var shown = key === 'all' || group.data('widget-group') === key;
                    group.toggleClass('is-filter-hidden', !shown);
                    if (shown && key !== 'all' && group.hasClass('is-collapsed')) {
                        setGroupCollapsed(group, false);
                    }
                });
                if (remember) {
                    try { localStorage.setItem(FILTER_KEY, key); } catch (e) {}
                }
                loadStaleWidgets(container);
                updateSearchStatus(searchTerms());
                // Charts that were hidden need their size recomputed
                window.dispatchEvent(new Event('resize'));
            }

            container.on('click', '[data-group-filter]', function () {
                setGroupFilter($(this).data('group-filter'), true);
            });

            var savedFilter = 'all';
            try { savedFilter = localStorage.getItem(FILTER_KEY) || 'all'; } catch (e) {}
            setGroupFilter(savedFilter, false);

            showRange(initialStart, initialEnd);
            initWidgets(container);
            queueWidgets(container.find('[data-widget-slot]'));
        });
    </script>
@endsection
