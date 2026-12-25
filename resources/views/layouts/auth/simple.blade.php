<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-dvh bg-black text-white antialiased">

        <div class="flex min-h-dvh flex-col">

            <main class="flex flex-1 items-center justify-center px-6 py-12">

                <div class="flex w-full max-w-sm flex-col">

                    <a href="{{ route('home') }}"
                        class="mb-8 flex justify-center"
                        wire:navigate>

                        <img
                            src="{{ asset('loginscreen.png') }}"
                            alt="Raidió na Life"
                            class="h-auto w-full max-w-[280px] object-contain"
                        />

                    </a>

                    <div class="mb-8 text-center">
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-zinc-400">
                            {{ __('Management platform') }}
                        </p>

                        <div class="mx-auto mt-5 h-px w-12 bg-rnal"></div>
                    </div>

                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>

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

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts

    </body>
</html>
