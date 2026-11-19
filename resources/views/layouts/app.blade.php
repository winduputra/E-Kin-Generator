<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Flash Messages -->
            @if (session('success') || session('warning') || session('error'))
                @php
                    $flashType = session('error') ? 'error' : (session('warning') ? 'warning' : 'success');
                    $flashClasses = [
                        'success' => 'border-emerald-500 bg-emerald-50 text-emerald-800',
                        'warning' => 'border-amber-500 bg-amber-50 text-amber-800',
                        'error' => 'border-red-500 bg-red-50 text-red-800',
                    ][$flashType];
                @endphp
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 7000)"
                    x-cloak
                    class="fixed top-4 right-4 z-[70] w-full max-w-sm px-4 sm:px-0"
                >
                    <div class="rounded-lg border-l-4 {{ $flashClasses }} px-4 py-3 shadow-lg">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium">{{ session($flashType) }}</p>
                            <button type="button" @click="show = false" class="text-xs font-bold opacity-60 hover:opacity-100">
                                &times;
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
