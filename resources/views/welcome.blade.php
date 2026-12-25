<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Raidió na Life — {{ __('Management platform') }}</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-dvh bg-black text-white antialiased">

    <div class="flex min-h-dvh flex-col">

        <main class="flex flex-1 items-center justify-center px-6 py-16">

            <div class="w-full max-w-md text-center">

                <img
                    src="{{ asset('loginscreen.png') }}"
                    alt="Raidió na Life"
                    class="mx-auto mb-10 h-auto w-full max-w-[320px] object-contain"
                />

                <h1 class="text-xl font-medium tracking-tight">
                    {{ __('Management platform') }}
                </h1>

                <p class="mt-2 text-sm text-zinc-400">
                    {{ __('Broadcasting, content and administration') }}
                </p>

                <div class="mx-auto my-8 h-px w-12 bg-rnal"></div>

                @auth
                    <a href="{{ route('dashboard') }}"
                        class="inline-flex min-w-48 items-center justify-center
                            rounded-lg bg-rnal px-8 py-3
                            text-sm font-semibold text-black
                            transition-colors hover:bg-rnal-hover">
                        {{ __('Dashboard') }}
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="inline-flex min-w-48 items-center justify-center
                            rounded-lg bg-rnal px-8 py-3
                            text-sm font-semibold text-black
                            transition-colors hover:bg-rnal-hover">
                        {{ __('Log in') }}
                    </a>
                @endauth

                <p class="mt-6 text-xs text-zinc-500">
                    {{ __('Authorised personnel only') }}
                </p>

            </div>

        </main>

        <footer class="space-y-2 px-6 py-8 text-center text-xs text-zinc-500">

            <p>
                &copy; {{ now()->year }} Raidió na Life.
                {{ __('All rights reserved.') }}
            </p>

            <p>
                {{ __('Designed and developed by') }}
                <a href="https://busylittlepixels.com"
                    class="text-zinc-400 transition-colors hover:text-white">
                    Busylittlepixels.
                </a>
            </p>

        </footer>

    </div>

</body>
</html>
