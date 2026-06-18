<x-layouts::auth :title="__('Sign up')">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Crea un nuovo account" description="Inserisci i tuoi dati per registrarti come docente" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="name"
                label="Nome completo"
                :value="old('name')"
                type="text"
                required
                autofocus
                placeholder="Mario Rossi"
            />

            <flux:input
                name="email"
                label="Indirizzo Email"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <flux:input
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Crea una password (min 8 caratteri)"
                viewable
            />

            <flux:input
                name="password_confirmation"
                label="Conferma Password"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Ripeti la password"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full">
                    Registrati
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600 dark:text-zinc-400">
            <span>Hai già un account?</span>
            <flux:link :href="route('login')" wire:navigate>Accedi</flux:link>
        </div>
    </div>
</x-layouts::auth>
