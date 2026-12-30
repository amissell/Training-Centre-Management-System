<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1324">
    <title>@yield('title', 'Tableau de bord') · TCMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
    <a href="#main-content" class="sr-only z-50 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-900 shadow focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Aller au contenu</a>

    @php
        $navigationSections = [
            ['label' => 'Espace de travail', 'items' => [
                ['label' => 'Tableau de bord', 'route' => 'admin.dashboard'],
            ]],
            ['label' => 'Gestion', 'items' => [
                ['label' => 'Étudiants', 'route' => 'admin.students.index'],
                ['label' => 'Formateurs', 'route' => 'admin.trainers.index'],
                ['label' => 'Formations', 'route' => 'admin.courses.index'],
                ['label' => 'Groupes de formation', 'route' => 'admin.training-groups.index'],
                ['label' => 'Inscriptions', 'route' => 'admin.enrollments.index'],
                ['label' => 'Salles de formation', 'route' => 'admin.classrooms.index'],
            ]],
            ['label' => 'Opérations', 'items' => [
                ['label' => 'Planning', 'route' => 'admin.schedules.index'],
                ['label' => 'Présences', 'route' => 'admin.attendance.index'],
            ]],
            ['label' => 'Finances et indicateurs', 'items' => [
                ['label' => 'Paiements', 'route' => 'admin.payments.index'],
                ['label' => 'Rapports', 'route' => 'admin.reports.index'],
                ['label' => 'Paramètres', 'route' => 'admin.settings.index'],
            ]],
        ];
        $administratorName = auth()->user()->name;
        $administratorInitials = collect(explode(' ', trim($administratorName)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div id="admin-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/60 backdrop-blur-sm lg:hidden" data-sidebar-backdrop></div>
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-[17rem] -translate-x-full flex-col border-r border-white/5 bg-[#0b1324] text-white transition-transform duration-200 lg:translate-x-0" data-sidebar inert aria-hidden="true">
        <div class="flex h-[4.5rem] items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-500 text-xs font-black tracking-tight text-white shadow-lg shadow-indigo-950/40">TC</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold tracking-tight">{{ $centreName }}</p>
                <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">Système de gestion</p>
            </div>
            <button class="rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-400 lg:hidden" type="button" aria-label="Fermer la navigation" data-sidebar-close>
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <nav class="flex-1 space-y-7 overflow-y-auto px-3 py-6" aria-label="Navigation administration">
            @foreach ($navigationSections as $section)
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">{{ $section['label'] }}</p>
                    <div class="space-y-1">
                        @foreach ($section['items'] as $item)
                            <x-admin.nav-item :label="$item['label']" :route="$item['route']" />
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3 rounded-xl bg-white/[0.04] p-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-xs font-bold text-indigo-200">{{ $administratorInitials ?: 'AD' }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-slate-200">{{ $administratorName }}</p>
                    <p class="mt-0.5 text-[10px] text-slate-500">Administrateur</p>
                </div>
                <span class="h-2 w-2 rounded-full bg-emerald-400" aria-label="Compte actif"></span>
            </div>
            <p class="px-3 pt-4 text-[10px] text-slate-600">TCMS <span aria-hidden="true">·</span> {{ now()->format('Y') }}</p>
        </div>
    </aside>

    <div class="min-h-screen lg:pl-[17rem]">
        <header class="sticky top-0 z-20 flex min-h-[4.5rem] items-center justify-between gap-4 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-xl sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button class="-ml-2 rounded-lg p-2 text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600 lg:hidden" type="button" aria-label="Ouvrir la navigation" aria-expanded="false" aria-controls="admin-sidebar" data-sidebar-toggle>
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <p class="hidden text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400 sm:block">TCMS <span aria-hidden="true">/</span> Administrationistration</p>
                    <h1 class="truncate text-base font-semibold tracking-tight text-slate-900 sm:mt-0.5 sm:text-lg">@yield('heading', 'Tableau de bord')</h1>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden text-right sm:block">
                    <p class="text-xs font-semibold text-slate-800">{{ $administratorName }}</p>
                    <p class="text-[10px] text-slate-500">Administrateur du centre</p>
                </div>
                <span class="hidden h-9 w-9 items-center justify-center rounded-full border border-indigo-100 bg-indigo-50 text-xs font-bold text-indigo-700 sm:flex" aria-hidden="true">{{ $administratorInitials ?: 'AD' }}</span>
                <span class="hidden h-7 w-px bg-slate-200 sm:block" aria-hidden="true"></span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <x-admin.button variant="secondary" size="sm" type="submit" class="min-h-9">Déconnexion</x-admin.button>
                </form>
            </div>
        </header>

        <main id="main-content" class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <div class="mb-6 flex flex-col gap-1">
                @hasSection('page-description')
                    <p class="max-w-3xl text-sm leading-6 text-slate-500">@yield('page-description')</p>
                @endif
            </div>

            @if (session('status'))
                <x-admin.alert type="success" class="mb-5" data-toast>{{ session('status') }}</x-admin.alert>
            @endif
            @if ($errors->has('business_rule'))
                <x-admin.alert type="error" class="mb-5">{{ $errors->first('business_rule') }}</x-admin.alert>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
