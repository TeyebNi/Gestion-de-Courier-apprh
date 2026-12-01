<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Gestion Courier') }}</title>

    <!-- Scripts / Styles (Bootstrap via Vite, comme le reste du projet) -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="text-end px-3 pt-2">
        @if(app()->getLocale() === 'ar')
        <a href="{{ route('langue', 'fr') }}" lang="fr">Français</a>
        @else
        <a href="{{ route('langue', 'ar') }}" lang="ar">العربية</a>
        @endif
    </div>
    <main class="py-4">
        @yield('content')
    </main>
</body>
</html>
