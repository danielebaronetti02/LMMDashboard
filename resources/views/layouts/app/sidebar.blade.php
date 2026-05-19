<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            {{-- Switch tema desktop --}}
            <div class="px-3 pb-3">
                <button
                    id="theme-toggle"
                    type="button"
                    onclick="toggleTheme()"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-700 shadow-sm transition hover:bg-neutral-100 dark:border-neutral-700 dark:bg-zinc-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
                >
                    <span id="theme-icon">🌙</span>
                    <span id="theme-label">Scuro</span>
                </button>
            </div>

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

        <script>
            window.updateThemeButton = function () {
                const isDark = document.documentElement.classList.contains('dark');

                const icon = document.getElementById('theme-icon');
                const label = document.getElementById('theme-label');
                const mobileIcon = document.getElementById('theme-icon-mobile');
                const mobileLabel = document.getElementById('theme-label-mobile');

                if (icon && label) {
                    icon.textContent = isDark ? '☀️' : '🌙';
                    label.textContent = isDark ? 'Chiaro' : 'Scuro';
                }

                if (mobileIcon && mobileLabel) {
                    mobileIcon.textContent = isDark ? '☀️' : '🌙';
                    mobileLabel.textContent = isDark ? 'Chiaro' : 'Scuro';
                }
            };

            window.toggleTheme = function () {
                const isDark = document.documentElement.classList.toggle('dark');

                localStorage.setItem('theme', isDark ? 'dark' : 'light');

                window.updateThemeButton();
            };

            document.addEventListener('DOMContentLoaded', function () {
                window.updateThemeButton();
            });

            document.addEventListener('livewire:navigated', function () {
                window.updateThemeButton();
            });
        </script>
    </body>
</html>
