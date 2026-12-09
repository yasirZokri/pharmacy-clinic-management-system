<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Pharmacy System') }}</title>

        <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @stack('head')

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="font-sans antialiased text-gray-900">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-app-surface">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 lg:hidden">
                <button type="button" @click="sidebarOpen = true"
                        class="rounded-md p-2 text-gray-600 hover:bg-gray-100" aria-label="Open menu">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <a href="{{ route(auth()->user()->homeRoute()) }}" class="font-semibold text-primary-700">{{ config('app.name') }}</a>
            </header>

            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

            <aside x-cloak
                   class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full border-r border-gray-200 bg-gradient-to-b from-white to-primary-50 transition-transform duration-200 lg:translate-x-0"
                   :class="sidebarOpen && 'translate-x-0'">
                <x-layout.sidebar />
            </aside>

            <div class="lg:pl-64">
                <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
                    @if (session('status'))
                        <x-ui.alert variant="success" :message="session('status')" />
                    @endif

                    @if (session('error'))
                        <x-ui.alert variant="error" :message="session('error')" />
                    @endif

                    @if (session('info'))
                        <x-ui.alert variant="info" :message="session('info')" />
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
