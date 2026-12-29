<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Belova')</title>

    <!-- Bootstrap (CDN) -->
    <link href="{{ asset('vendor/bootstrap-4.6.2/bootstrap.min.css') }}" rel="stylesheet" />
    <!-- DataTables CSS -->
    <link href="{{ asset('vendor/datatables-1.13.6/jquery.dataTables.min.css') }}" rel="stylesheet" />
    @stack('styles')
    <style>
        body {
            padding-top: 0;
            margin: 0;
            min-height: 100vh;
            background-image: url('{{ asset('img/templates/website_bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
    </style>
</head>
<body>
    @yield('content')

    <!-- Scripts -->
    <script src="{{ asset('vendor/jquery-3.6.4/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap-4.6.2/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables-1.13.6/jquery.dataTables.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
