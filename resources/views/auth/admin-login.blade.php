<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin sign in · Training Centre</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-md items-center px-5 py-12">
        <section class="w-full rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-indigo-700">Training Centre</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight">Admin sign in</h1>
            <p class="mt-2 text-sm text-slate-600">Use your administrator account to continue.</p>

            <form class="mt-8 space-y-5" method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div>
                    <label class="mb-1.5 block text-sm font-medium" for="email">Email address</label>
                    <input class="w-full rounded-lg border border-slate-300 px-3 py-2.5 shadow-sm focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-200" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium" for="password">Password</label>
                    <input class="w-full rounded-lg border border-slate-300 px-3 py-2.5 shadow-sm focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-200" id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button class="w-full rounded-lg bg-indigo-700 px-4 py-2.5 font-semibold text-white hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2" type="submit">Sign in</button>
            </form>
        </section>
    </main>
</body>
</html>
