<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1324">
    <title>Connexion administrateur · TCMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[minmax(20rem,0.9fr)_1.1fr]">
        <section class="relative hidden overflow-hidden bg-[#0b1324] px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16">
            <div class="pointer-events-none absolute -right-24 top-1/4 h-80 w-80 rounded-full border border-white/[0.06]"></div>
            <div class="pointer-events-none absolute -right-8 top-[30%] h-48 w-48 rounded-full border border-white/[0.06]"></div>
            <div class="relative flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-500 text-sm font-black tracking-tight shadow-lg shadow-indigo-950/50">TC</span>
                <div>
                    <p class="text-sm font-semibold tracking-tight">Centre de formation</p>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Système de gestion</p>
                </div>
            </div>

            <div class="relative max-w-lg py-12">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-300">Gestion du centre de formation</p>
                <h1 class="mt-5 text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Une vision claire de votre centre.</h1>
                <p class="mt-5 max-w-md text-base leading-7 text-slate-400">Gérez les étudiants, les formations, le planning et les finances depuis un espace unique.</p>
                <div class="mt-10 flex items-center gap-3 border-t border-white/10 pt-6">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                    </span>
                    <p class="text-xs leading-5 text-slate-400">Accès privé réservé à l’administrateur<br><span class="text-slate-500">Les données du centre restent dans votre espace.</span></p>
                </div>
            </div>

            <p class="relative text-xs text-slate-600">© {{ now()->format('Y') }} TCMS <span aria-hidden="true">·</span> Portail administrateur</p>
        </section>

        <section class="flex min-h-screen flex-col justify-center px-5 py-10 sm:px-10 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-xs font-black text-white">TC</span>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Centre de formation</p>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">Système de gestion</p>
                    </div>
                </div>

                <div class="mb-8">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">Bon retour</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Connectez-vous à votre compte</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Saisissez vos identifiants administrateur pour continuer.</p>
                </div>

                <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-7" method="POST" action="{{ route('admin.login.store') }}">
                    @csrf
                    <x-admin.input name="email" label="Adresse e-mail" type="email" autocomplete="username" required autofocus placeholder="admin@example.com" />
                    <x-admin.input name="password" label="Mot de passe" type="password" autocomplete="current-password" required />
                    <x-admin.button type="submit" class="w-full">
                        Se connecter en toute sécurité
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </x-admin.button>
                    <p class="flex items-start justify-center gap-2 text-center text-xs leading-5 text-slate-500">
                        <svg aria-hidden="true" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="10" width="14" height="11" rx="2"/><path stroke-linecap="round" d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                        Ce portail est réservé aux administrateurs autorisés.
                    </p>
                </form>

                <p class="mt-8 text-center text-xs text-slate-400">Besoin d’un accès ? Contactez l’administrateur du centre.</p>
            </div>
        </section>
    </main>
</body>
</html>
