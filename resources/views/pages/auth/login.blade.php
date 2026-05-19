<x-layouts::auth :title="__('Accedi')">
    <div class="flex flex-col gap-6">
        {{-- Header con titolo e descrizione personalizzata --}}
        <div class="space-y-2 text-center">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">LLMDashboard</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Inserisci le tue credenziali per accedere all'area riservata.</p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                label="Indirizzo Email"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="admin@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    label="Password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="La tua password"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0 text-blue-600 dark:text-blue-400" :href="route('password.request')" wire:navigate>
                        Password dimenticata?
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" label="Ricordami su questo dispositivo" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full py-2.5 text-base" data-test="login-button">
                    Accedi al sistema
                </flux:button>
            </div>
        </form>

        @if (Route::has('register'))
            <div class="text-sm text-center text-slate-600 dark:text-slate-400">
                <span>Non hai ancora un account?</span>
                <flux:link :href="route('register')" wire:navigate class="font-semibold text-blue-600 dark:text-blue-400">Registrati ora</flux:link>
            </div>
        @endif
    </div>
</x-layouts::auth>
