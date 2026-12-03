@extends('layouts.erm.app')

@section('title', 'Widget Dashboard')

@section('navbar')
    @include('dashboard.navbar')
@endsection

@section('content')
    <style>
        .wa {
            --wa-ink: #1e293b;
            --wa-muted: #64748b;
            --wa-faint: #94a3b8;
            --wa-line: #e2e8f0;
            --wa-surface: #ffffff;
            --wa-surface-2: #f8fafc;
            --wa-hover: #f1f5f9;
            --wa-accent: #2563eb;
            --wa-accent-soft: #eff6ff;
            --wa-accent-line: #93c5fd;
            --wa-check-line: #cbd5e1;
            color: var(--wa-ink);
            padding-top: 16px;
            padding-bottom: 24px;
        }

        html.theme-dark .wa {
            --wa-ink: #edf0f5;
            --wa-muted: #9aa3b8;
            --wa-faint: #7d869c;
            --wa-line: #3a4160;
            --wa-surface: #2c3144;
            --wa-surface-2: #262b3c;
            --wa-hover: #343a50;
            --wa-accent: #6ea8f7;
            --wa-accent-soft: rgba(57, 135, 229, 0.16);
            --wa-accent-line: rgba(110, 168, 247, 0.5);
            --wa-check-line: #7d869c;
        }

        /* Header */
        .wa-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .wa-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .wa-sub {
            margin: 2px 0 0;
            color: var(--wa-muted);
            font-size: 0.8rem;
            max-width: 720px;
        }

        .wa-search {
            width: 260px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid var(--wa-line);
            background: var(--wa-surface);
            color: var(--wa-ink);
            font-size: 0.8rem;
        }

        /* Category filter */
        .wa-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }

        .wa-filter-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid var(--wa-line);
            background: var(--wa-surface);
            color: var(--wa-muted);
            font-size: 0.76rem;
            font-weight: 600;
            line-height: 1.4;
            cursor: pointer;
        }

        .wa-filter-item:hover {
            border-color: var(--wa-accent-line);
            color: var(--wa-ink);
        }

        .wa-filter-item.is-active {
            background: var(--wa-accent);
            border-color: var(--wa-accent);
            color: #fff;
        }

        .wa-filter-item svg {
            width: 13px;
            height: 13px;
        }

        .wa-filter-item small {
            font-size: 0.7rem;
            font-weight: 600;
            opacity: 0.7;
        }

        /* Matrix: rows = widgets, columns = roles */
        .wa-matrix-wrap {
            background: var(--wa-surface);
            border: 1px solid var(--wa-line);
            border-radius: 12px;
            overflow: auto;
            max-height: calc(100vh - 230px);
        }

        .wa-matrix {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            font-size: 0.8rem;
        }

        .wa-matrix th,
        .wa-matrix td {
            border-bottom: 1px solid var(--wa-line);
            background: var(--wa-surface);
        }

        /* Role header (sticky top, vertical text) */
        .wa-matrix thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--wa-surface-2);
            vertical-align: bottom;
            border-bottom: 1px solid var(--wa-line);
        }

        .wa-col-role {
            width: 40px;
            min-width: 40px;
            padding: 8px 0 6px;
            text-align: center;
            border-left: 1px solid var(--wa-line);
        }

        .wa-role-name {
            display: inline-block;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--wa-muted);
            white-space: nowrap;
        }

        .wa-role-users {
            display: block;
            margin-top: 4px;
            font-size: 0.62rem;
            font-weight: 600;
            color: var(--wa-faint);
        }

        /* Widget column (sticky left) */
        .wa-col-widget {
            position: sticky;
            left: 0;
            z-index: 1;
            width: 280px;
            min-width: 280px;
            max-width: 280px;
            padding: 6px 12px;
            text-align: left;
            font-weight: 400;
            box-shadow: 1px 0 0 var(--wa-line);
        }

        .wa-matrix thead .wa-col-widget {
            z-index: 3;
            padding-bottom: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--wa-faint);
        }

        .wa-widget-name {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin: 0;
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .wa-widget-meta {
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--wa-faint);
            white-space: nowrap;
        }

        .wa-widget-meta.is-warning {
            color: #d97706;
        }

        .wa-widget-desc {
            margin: 1px 0 0;
            font-size: 0.7rem;
            line-height: 1.3;
            color: var(--wa-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Category row */
        .wa-group-row th {
            padding: 0;
            background: var(--wa-surface-2);
        }

        .wa-group-label {
            position: sticky;
            left: 0;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            white-space: nowrap;
        }

        .wa-group-label svg {
            width: 14px;
            height: 14px;
            color: var(--wa-accent);
        }

        .wa-group-title {
            font-size: 0.8rem;
            font-weight: 700;
        }

        .wa-group-sub,
        .wa-group-count {
            font-size: 0.7rem;
            font-weight: 400;
            color: var(--wa-muted);
        }

        .wa-group-count {
            font-weight: 600;
            color: var(--wa-faint);
        }

        /* Checkbox cell */
        .wa-cell {
            padding: 0;
            text-align: center;
            vertical-align: middle;
            border-left: 1px solid var(--wa-line);
        }

        .wa-cell:has(input:checked) {
            background: var(--wa-accent-soft);
        }

        .wa-check {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            min-height: 40px;
            margin: 0;
            cursor: pointer;
        }

        .wa-check input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .wa-check span {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            border: 1.5px solid var(--wa-check-line);
            background: transparent;
            transition: background 0.12s ease, border-color 0.12s ease;
        }

        .wa-check:hover span {
            border-color: var(--wa-accent);
        }

        .wa-check input:checked + span {
            border-color: var(--wa-accent);
            background: var(--wa-accent) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='white' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M3.5 8.5l3 3 6-7'/%3E%3C/svg%3E") center / 12px no-repeat;
        }

        .wa-check input:focus-visible + span {
            outline: 2px solid var(--wa-accent);
            outline-offset: 2px;
        }

        .wa-check.is-saving span {
            opacity: 0.4;
        }

        /* Crosshair highlight: row + column under the cursor */
        .wa-widget:hover > th,
        .wa-widget:hover > td:not(:has(input:checked)),
        .wa-matrix .is-col-hover:not(:has(input:checked)) {
            background: var(--wa-hover);
        }

        .wa-matrix thead th.is-col-hover .wa-role-name {
            color: var(--wa-accent);
        }

        .wa-empty {
            padding: 24px;
            text-align: center;
            color: var(--wa-muted);
            font-size: 0.85rem;
            border: 1px dashed var(--wa-line);
            border-radius: 12px;
        }

        .wa-note {
            font-size: 0.75rem;
            color: var(--wa-muted);
            margin-top: 10px;
        }

        .wa-note code {
            font-size: 0.72rem;
        }

        @media (max-width: 767.98px) {
            .wa-col-widget {
                width: 180px;
                min-width: 180px;
                max-width: 180px;
            }

            .wa-group-sub {
                display: none;
            }

            .wa-search {
                width: 100%;
            }
        }
    </style>

    @php
        $groups = \App\Support\Dashboard\DashboardWidgets::grouped($widgets);
        $colspan = $roles->count() + 1;
    @endphp

    <div class="container-fluid wa">
        <div class="wa-head">
            <div>
                <h1 class="wa-title">Widget Dashboard</h1>
                <p class="wa-sub">Centang role yang boleh melihat setiap widget di dashboard utama. User melihat gabungan widget dari semua role yang dimilikinya. Perubahan langsung tersimpan.</p>
            </div>
            <input type="search" id="wa-search" class="form-control wa-search" placeholder="Cari widget atau role…" aria-label="Cari widget atau role">
        </div>

        @if (count($groups) > 1)
            <div class="wa-filter" role="group" aria-label="Filter kategori">
                <button type="button" class="wa-filter-item is-active" data-filter="">
                    Semua <small>{{ $widgets->count() }}</small>
                </button>
                @foreach ($groups as $group)
                    <button type="button" class="wa-filter-item" data-filter="{{ $group['key'] }}">
                        <i data-feather="{{ $group['icon'] }}"></i>
                        {{ $group['label'] }}
                        <small>{{ $group['widgets']->count() }}</small>
                    </button>
                @endforeach
            </div>
        @endif

        @if (count($groups))
            <div class="wa-matrix-wrap">
                <table class="wa-matrix">
                    <thead>
                        <tr>
                            <th class="wa-col-widget">Widget</th>
                            @foreach ($roles as $role)
                                <th class="wa-col-role" data-role="{{ strtolower($role->name) }}" title="{{ $role->name }} · {{ $role->users_count }} user">
                                    <span class="wa-role-name">{{ $role->name }}</span>
                                    <span class="wa-role-users">{{ $role->users_count }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    @foreach ($groups as $group)
                        <tbody class="wa-group" data-group="{{ $group['key'] }}">
                            <tr class="wa-group-row">
                                <th colspan="{{ $colspan }}" class="js-group-cell">
                                    <span class="wa-group-label">
                                        <i data-feather="{{ $group['icon'] }}"></i>
                                        <span class="wa-group-title">{{ $group['label'] }}</span>
                                        <span class="wa-group-sub">· {{ $group['sub'] }}</span>
                                        <span class="wa-group-count js-group-count">· {{ $group['widgets']->count() }} widget</span>
                                    </span>
                                </th>
                            </tr>

                            @foreach ($group['widgets'] as $widget)
                                <tr class="wa-widget" data-search="{{ strtolower($widget->widget_name . ' ' . $widget->description . ' ' . $group['label']) }}">
                                    <th class="wa-col-widget" scope="row">
                                        <div class="wa-widget-name">
                                            <span>{{ $widget->widget_name }}</span>
                                            <span class="wa-widget-meta" title="Lebar kolom · urutan dalam grup">{{ $widget->column_span }}/12 · #{{ $widget->order }}</span>
                                            @unless ($widget->view_exists)
                                                <span class="wa-widget-meta is-warning">View tidak ditemukan</span>
                                            @endunless
                                        </div>
                                        <p class="wa-widget-desc" title="{{ $widget->description }}">{{ $widget->description ?: '—' }}</p>
                                    </th>
                                    @foreach ($roles as $role)
                                        <td class="wa-cell" data-role="{{ strtolower($role->name) }}">
                                            <label class="wa-check" title="{{ $widget->widget_name }} — {{ $role->name }}">
                                                <input type="checkbox"
                                                       class="js-widget-access"
                                                       data-widget="{{ $widget->key }}"
                                                       data-role-id="{{ $role->id }}"
                                                       aria-label="{{ $widget->widget_name }} untuk {{ $role->name }}"
                                                       @checked(!empty($granted[$role->id][$widget->permission]))>
                                                <span></span>
                                            </label>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>

            <div class="wa-empty js-no-result mt-2" style="display:none">Tidak ada widget yang cocok.</div>
        @else
            <div class="wa-empty">Belum ada widget. Tambahkan widget di <code>config/dashboard_widgets.php</code>.</div>
        @endif

        <p class="wa-note">
            Widget baru ditambahkan lewat kode (<code>config/dashboard_widgets.php</code>), jadi selalu sama di lokal dan production.
            Angka di bawah nama role = jumlah user dengan role tersebut; <code>6/12 · #20</code> = lebar kolom dan urutan dalam grup.
            Ketik nama role di pencarian untuk menampilkan kolom role itu saja.
        </p>
    </div>
@endsection

@section('scripts')
    <script>
        $(function () {
            var csrf = $('meta[name="csrf-token"]').attr('content');
            var activeGroup = '';
            var totalRoles = $('.wa-col-role').length;

            function toast(icon, title) {
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 2200 });
                }
            }

            $(document).on('change', '.js-widget-access', function () {
                var input = $(this);
                var label = input.closest('.wa-check');
                var granted = input.is(':checked');

                label.addClass('is-saving');
                input.prop('disabled', true);

                $.ajax({
                    url: @json(route('dashboard.widgets.toggle')),
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    data: {
                        widget: input.data('widget'),
                        role_id: input.data('role-id'),
                        granted: granted ? 1 : 0
                    }
                }).done(function (response) {
                    toast('success', response.message || 'Tersimpan');
                }).fail(function () {
                    input.prop('checked', !granted);
                    toast('error', 'Gagal menyimpan. Silakan coba lagi.');
                }).always(function () {
                    label.removeClass('is-saving');
                    input.prop('disabled', false);
                });
            });

            // Column highlight for the role under the cursor
            $('.wa-matrix').on('mouseenter', '[data-role]', function () {
                $('.wa-matrix [data-role="' + $(this).data('role') + '"]').addClass('is-col-hover');
            }).on('mouseleave', '[data-role]', function () {
                $('.wa-matrix .is-col-hover').removeClass('is-col-hover');
            });

            // Category filter + search. A search that matches role names shows only those role columns;
            // otherwise it filters widgets by name/description/category.
            function applyFilter() {
                var q = $.trim($('#wa-search').val()).toLowerCase();
                var matchedRoles = q ? $('.wa-col-role').filter(function () {
                    return String($(this).data('role')).indexOf(q) !== -1;
                }).map(function () { return $(this).data('role'); }).get() : [];
                var roleMode = matchedRoles.length > 0;
                var anyVisible = false;

                $('.wa-matrix [data-role]').each(function () {
                    $(this).toggle(!roleMode || matchedRoles.indexOf($(this).data('role')) !== -1);
                });
                $('.js-group-cell').attr('colspan', (roleMode ? matchedRoles.length : totalRoles) + 1);

                $('.wa-group').each(function () {
                    var group = $(this);
                    var inCategory = !activeGroup || group.data('group') === activeGroup;
                    var visible = 0;

                    group.find('.wa-widget').each(function () {
                        var row = $(this);
                        var show = inCategory && (roleMode || !q || String(row.data('search')).indexOf(q) !== -1);
                        row.toggle(show);
                        if (show) {
                            visible++;
                        }
                    });

                    group.toggle(visible > 0);
                    group.find('.js-group-count').text('· ' + visible + ' widget');
                    anyVisible = anyVisible || visible > 0;
                });

                $('.wa-matrix-wrap').toggle(anyVisible);
                $('.js-no-result').toggle(!anyVisible);
            }

            $('.wa-filter-item').on('click', function () {
                activeGroup = $(this).data('filter') || '';
                $('.wa-filter-item').removeClass('is-active');
                $(this).addClass('is-active');
                applyFilter();
            });

            $('#wa-search').on('input', applyFilter);

            if (window.feather) {
                feather.replace();
            }
        });
    </script>
@endsection
