<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') === 'Laravel' ? 'Laundry Dhafin' : config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets-admin/img/favicon/favicon-32x32.png') }}">

    @include('layouts.admin.css')
</head>

<body>
    @include('layouts.admin.sidebar')
    <div class="lw-overlay" id="lwOverlay" aria-hidden="true"></div>

    <div class="lw-main">
        @include('layouts.admin.header')

        <main class="lw-content" id="main">
            @include('layouts.admin.alerts')

            @yield('content')
        </main>

        @include('layouts.admin.footer')
    </div>

    @include('layouts.admin.js')
    @stack('scripts')
</body>

</html>
