<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible class="dark border-e border-zinc-800 bg-black dark:border-zinc-800 dark:bg-black">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse />
            </flux:sidebar.header>

            <flux:sidebar.nav class="gap-5">
                <div class="flex flex-col gap-1.5">
                    <div class="px-3 py-2 text-sm font-medium text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                        {{ __('Platform') }}
                    </div>
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="px-3 py-2 text-sm font-medium text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                        {{ __('Broadcasting') }}
                    </div>
                    <flux:sidebar.item icon="calendar-days" :href="route('schedule')" :current="request()->routeIs('schedule')" wire:navigate>
                        {{ __('Programme schedule') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="signal" :href="route('shows')" :current="request()->routeIs('shows', 'shows.*', 'programme-categories')" wire:navigate>
                        {{ __('Shows') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="microphone" :href="route('presenters')" :current="request()->routeIs('presenters')" wire:navigate>
                        {{ __('Presenters') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="musical-note" :href="route('podcasts')" :current="request()->routeIs('podcasts')" wire:navigate>
                        {{ __('Podcasts') }}
                    </flux:sidebar.item>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="px-3 py-2 text-sm font-medium text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                        {{ __('Content') }}
                    </div>
                    @can('manage-settings')
                        <flux:sidebar.item
                            icon="adjustments-horizontal"
                            :href="route('site-settings')"
                            :current="request()->routeIs('site-settings')"
                            wire:navigate
                        >{{ __('Website settings') }}</flux:sidebar.item>
                    @endcan
                    <flux:sidebar.item icon="document-text" :href="route('pages')" :current="request()->routeIs('pages', 'pages.*')" wire:navigate>
                        {{ __('Pages') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="newspaper" :href="route('news')" :current="request()->routeIs('news', 'news.*', 'news-categories', 'news-tags')" wire:navigate>
                        {{ __('News & announcements') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="photo" :href="route('media')" :current="request()->routeIs('media')" wire:navigate>
                        {{ __('Media library') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="megaphone"
                        :href="route('advertising')"
                        :current="request()->routeIs('advertising', 'advertising.*')"
                        wire:navigate>
                        {{ __('Advertising') }}
                    </flux:sidebar.item>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="px-3 py-2 text-sm font-medium text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                        {{ __('Administration') }}
                    </div>
                    
                    <flux:sidebar.item icon="chart-bar"
                        :href="route('analytics')"
                        :current="request()->routeIs('analytics')"
                        wire:navigate>
                        {{ __('Analytics') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="cog-6-tooth" :href="route('admin')" :current="request()->routeIs('admin')" wire:navigate>
                        {{ __('Settings') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('users')" :current="request()->routeIs('users')" wire:navigate>
                        {{ __('Users') }}
                    </flux:sidebar.item>
                </div>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:dropdown position="top" align="start">
                    <flux:sidebar.item icon="globe-alt">
                        {{ config('localisation.supported')[app()->getLocale()] ?? 'Gaeilge' }}
                    </flux:sidebar.item>

                    <flux:menu>
                        @foreach(config('localisation.supported') as $locale => $label)
                            <form method="POST" action="{{ route('language.update') }}">
                                @csrf
                                <input type="hidden" name="locale" value="{{ $locale }}">

                                <flux:menu.item
                                    as="button"
                                    type="submit"
                                    :icon="app()->getLocale() === $locale ? 'check' : 'globe-alt'"
                                    class="w-full"
                                >
                                    {{ $label }}
                                </flux:menu.item>
                            </form>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
