<x-layouts::app :title="__('Dashboard')">

    <div class="flex w-full flex-1 flex-col gap-6">

        {{-- Dashboard header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">
                    {{ __('Dashboard') }}
                </flux:heading>

                <flux:subheading>
                    {{ __('Welcome back to Raidió na Life.') }}
                </flux:subheading>
            </div>

            <div class="flex items-center gap-3">
                <flux:badge color="zinc">
                    {{ __('Demo data') }}
                </flux:badge>

                <flux:text>
                    {{ now()->timezone('Europe/Dublin')->locale(app()->getLocale())->translatedFormat('j F Y') }}
                </flux:text>
            </div>
        </div>

        <flux:separator />

        {{-- Broadcasting --}}
        <div class="grid items-start gap-6 xl:grid-cols-3">

            <div class="xl:col-span-2">
                @include('partials.dashboard.on-air')
            </div>

            @include('partials.dashboard.up-next')

        </div>

        {{-- Key metrics --}}
        @include('partials.dashboard.stats')

        {{-- Audience and social activity --}}
        <div class="grid items-start gap-6 xl:grid-cols-3">

            <div class="xl:col-span-2">
                @include('partials.dashboard.listening-trends')
            </div>

            @include('partials.dashboard.social-mentions')

        </div>

        {{-- Operational overview --}}
        <div class="grid items-start gap-6 md:grid-cols-2">

            @include('partials.dashboard.editorial')
            @include('partials.dashboard.system-health')

        </div>

    </div>

</x-layouts::app>
