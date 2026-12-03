<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Training Centre</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen lg:flex">
        <div id="admin-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/40 lg:hidden" data-sidebar-backdrop></div>
        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-slate-950 text-white transition-transform lg:static lg:translate-x-0" data-sidebar inert aria-hidden="true">
            <div class="flex h-16 items-center border-b border-white/10 px-6">
                <span class="font-bold tracking-wide">Training Centre</span>
                <button class="ml-auto rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-400 lg:hidden" type="button" aria-label="Close navigation" data-sidebar-close>
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <nav class="flex-1 px-4 py-6" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" @class(['flex items-center rounded-lg px-3 py-2.5 text-sm font-semibold', 'bg-indigo-600 text-white' => request()->routeIs('admin.dashboard'), 'text-slate-300 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.dashboard')]) aria-current="page">
                    <span>Dashboard</span>
                </a>
            </nav>
            <div class="border-t border-white/10 p-4 text-xs text-slate-400">Training Centre Management System</div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="admin-sidebar" data-sidebar-toggle>
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-lg font-semibold">@yield('heading', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500" type="submit">Log out</button>
                    </form>
                </div>
            </header>
            <main class="mx-auto max-w-screen-2xl p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
