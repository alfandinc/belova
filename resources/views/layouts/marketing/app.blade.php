<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Company Portal')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta content="Admin & Dashboard Template" name="description" />
    <meta content="" name="author" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ asset('img/logo-favicon-belova.png') }}">

    <!-- ======= Early theme logic ======= -->
    <script>
        // Prevent flicker before theme loads
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.classList.add(savedTheme === 'light' ? 'theme-light' : 'theme-dark');
        document.documentElement.classList.add('no-transition');
    </script>

    

    <!-- Other CSS -->
    <link href="{{ asset('dastone/plugins/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/plugins/select2/select2.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/plugins/flatpickr/flatpickr.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/default/assets/css/icons.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/default/assets/css/metisMenu.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/plugins/daterangepicker/daterangepicker.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/plugins/sweet-alert2/sweetalert2.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('dastone/plugins/jquery-steps/jquery.steps.css')}}">
    <link href="{{ asset('dastone/plugins/animate/animate.css') }}" rel="stylesheet" />
    <link href="{{ asset('dastone/default/assets/css/icons.min.css')}}" rel="stylesheet" type="text/css" />

    <!-- Theme CSS -->
    @include('layouts.shared.theme_styles')

    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">

    @stack('styles')

    <style>
        body { visibility: hidden; }
        .no-transition *, .no-transition *::before, .no-transition *::after {
            transition: none !important;
        }
    </style>
</head>

<body>
    @yield('navbar')

    <div class="page-wrapper">
        @include('layouts.shared.topbar', ['topbarShowDateTime' => true, 'topbarDateTimeId' => 'marketing-date-time-display'])

        <div class="page-content">
            @yield('content')
            
        </div>
        @include('layouts.erm.footer')
    </div>

    <!-- Scripts -->
    <script src="{{ asset('dastone/default/assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/metismenu.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/waves.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/feather.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/simplebar.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/moment.js') }}"></script>
    <script src="{{ asset('dastone/plugins/daterangepicker/daterangepicker.js') }}"></script>
    <script src="{{ asset('dastone/plugins/select2/select2.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/timepicker/bootstrap-material-datetimepicker.js') }}"></script>
    <script src="{{ asset('dastone/plugins/jquery-steps/jquery.steps.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/datatables/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/datatables/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('dastone/plugins/apex-charts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('dastone/default/assets/js/app.js') }}"></script>

    <!-- Sweet-Alert  -->
        <script src="{{ asset('dastone/plugins/sweet-alert2/sweetalert2.min.js')}}"></script>

    <!-- CSRF Token for AJAX -->
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    </script>

    <!-- Theme Toggle Script -->
    <script>
        function applyTheme(isDark) {
            const html = document.documentElement;
            const bootstrapDark = document.getElementById('bootstrap-dark');
            const appDark = document.getElementById('app-dark');
            const bootstrapLight = document.getElementById('bootstrap-light');
            const appLight = document.getElementById('app-light');

            html.classList.add('no-transition');

            window.belovaSetThemeSheets(isDark);

            // Force style recalculation
            void bootstrapDark.offsetWidth;

            html.classList.remove('theme-dark', 'theme-light');
            html.classList.add(isDark ? 'theme-dark' : 'theme-light');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');

            setTimeout(() => {
                html.classList.remove('no-transition');
            }, 100);
        }

        document.addEventListener("DOMContentLoaded", function () {
            const toggle = document.getElementById('darkModeSwitch');
            const saved = localStorage.getItem('theme') || 'dark';
            const isDark = saved === 'dark';

            applyTheme(isDark);

            if (toggle) {
                toggle.checked = isDark;
                toggle.addEventListener('change', function () {
                    applyTheme(this.checked);
                });
            }

            // Show content after theme is applied
            document.body.style.visibility = 'visible';
        });
    </script>

    @include('partials.global_emotion_heartbeat')
    @include('partials.global_chat_widget')
    @yield('scripts')
    @stack('scripts')  <!-- Add this line -->

    @php
        // Marketing on marketing pages: today's hari penting + the coming ones whose reminder (H-x) has started
        $hpReminder = null;
        if (auth()->check() && request()->is('marketing*') && auth()->user()->hasRole('Marketing')) {
            try {
                $hpReminder = \App\Models\Marketing\HariPenting::reminders();
                if ($hpReminder['today']->isEmpty() && $hpReminder['soon']->isEmpty()) {
                    $hpReminder = null;
                }
            } catch (\Throwable $e) { $hpReminder = null; }
        }
    @endphp
    @if($hpReminder)
        @php
            $hpLine = function ($o, $extra = '') {
                $range = $o['start']->equalTo($o['end']) ? $o['start']->translatedFormat('d M') : $o['start']->translatedFormat('d M') . ' – ' . $o['end']->translatedFormat('d M');
                $desc = $o['model']->description ? '<br><small>' . e(\Illuminate\Support\Str::limit($o['model']->description, 120)) . '</small>' : '';
                return '<li><strong>' . e($o['model']->title) . '</strong> <span style="color:#888;">(' . e($range) . ')</span>' . $extra . $desc . '</li>';
            };
            $hpHtml = '';
            if ($hpReminder['today']->isNotEmpty()) {
                $hpHtml .= '<div style="text-align:left;font-weight:700;">Hari ini</div><ul style="padding-left:18px;text-align:left;">'
                    . $hpReminder['today']->map(fn ($o) => $hpLine($o))->implode('') . '</ul>';
            }
            if ($hpReminder['soon']->isNotEmpty()) {
                $hpHtml .= '<div style="text-align:left;font-weight:700;">Segera — siapkan kontennya</div><ul style="padding-left:18px;text-align:left;">'
                    . $hpReminder['soon']->map(fn ($o) => $hpLine($o, ' <b style="color:#e8590c;">H-' . \Carbon\Carbon::today()->diffInDays($o['start']) . '</b>'))->implode('') . '</ul>';
            }
        @endphp
        <script>
        document.addEventListener('DOMContentLoaded', function(){
            // once a day per user in this browser (all tabs)
            var key = 'hariPentingAlertShown_{{ auth()->id() }}_{{ now()->toDateString() }}';
            try { if (localStorage.getItem(key)) return; localStorage.setItem(key, '1'); } catch (e) {}
            Swal.fire({
                title: 'Hari Penting',
                html: @json($hpHtml),
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Lihat kalender',
                cancelButtonText: 'Tutup',
                width: 600
            }).then(function (r) { if (r.isConfirmed || r.value) window.location.href = @json(url('/marketing/hari-penting')); });
        });
        </script>
    @endif
    @include('partials.session_watch')
</body>
</html>
