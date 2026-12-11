<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Scripts -->
        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-surface px-4 py-10">
            <div class="absolute inset-x-0 top-0 h-64 bg-navy"></div>
            <div class="absolute -left-24 -top-24 h-64 w-64 rounded-full border-[48px] border-primary/20"></div>

            <div class="dga-card relative w-full max-w-md shadow-xl">
                <div class="dga-card-body p-6 sm:p-8">{{ $slot }}</div>
            </div>
        </div>

        @livewireScripts
        @include('partials.toasts')
    </body>
</html>
