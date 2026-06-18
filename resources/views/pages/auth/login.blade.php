<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">

        <x-auth-header
            :title="__('Accedi al tuo account')"
            :description="__('Inserisci la tua email e la tua password per accedere')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email -->
            <flux:input
                name="email"
                :label="__('Indirizzo Email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link
                        class="absolute end-0 top-0 text-sm"
                        :href="route('password.request')"
                        wire:navigate
                    >
                        {{ __('Password dimenticata?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me FIXED -->
            <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-800"
                >
                <span>{{ __('Remember me') }}</span>
            </label>

            <!-- Submit -->
            <div class="flex items-center justify-end">
                <flux:button
                    variant="primary"
                    type="submit"
                    class="w-full"
                    data-test="login-button"
                >
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>

        @if (Route::has('register'))
            <div class="text-center text-sm text-zinc-600 dark:text-zinc-400 space-x-1 rtl:space-x-reverse">
                <span>{{ __('Non hai un account?') }}</span>
                <flux:link :href="route('register')" wire:navigate>
                    {{ __('Registrati') }}
                </flux:link>
            </div>
        @endif

    </div>
</x-layouts::auth>
