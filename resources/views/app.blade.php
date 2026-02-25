<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Delcom Starter') }}</title>
    <link rel="icon" href="/img/logo/sdi-logo-dark.png" />

    <!-- Scripts -->
    @viteReactRefresh
    @if (!app()->runningUnitTests())
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @endif
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @routes
    @inertia
</body>

</html>
