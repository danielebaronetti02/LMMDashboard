<x-layouts::app :title="__('Crea Utente')">

    <div class="flex min-h-screen items-center justify-center px-6 py-10">
        <div class="w-full max-w-2xl">

            <div class="mb-6">
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                    ← Torna al pannello
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-lg dark:border-slate-700 dark:bg-slate-800">

                <div class="mb-8 text-center">
                    <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                        Crea nuovo utente
                    </h1>
                    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                        Aggiungi manualmente un Docente o un nuovo Amministratore
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            Nome completo
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        @error('name') <span class="mt-1.5 block text-xs font-semibold text-red-500">⚠️ {{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            Indirizzo Email
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        @error('email') <span class="mt-1.5 block text-xs font-semibold text-red-500">⚠️ {{ $message }}</span> @enderror
                    </div>

                    {{-- PASSWORD --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            Password
                        </label>
                        <input type="password" name="password" required
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        @error('password') <span class="mt-1.5 block text-xs font-semibold text-red-500">⚠️ {{ $message }}</span> @enderror
                    </div>

                    {{-- CONFERMA PASSWORD (Aggiunta!) --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            Conferma Password
                        </label>
                        <input type="password" name="password_confirmation" required
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">
                            Ruolo
                        </label>
                        <select name="role" required
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="docente" {{ old('role') === 'docente' ? 'selected' : '' }}>Docente</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Amministratore</option>
                        </select>
                        @error('role') <span class="mt-1.5 block text-xs font-semibold text-red-500">⚠️ {{ $message }}</span> @enderror
                    </div>

                    <div class="pt-4">
                        <button type="submit"
                                class="w-full rounded-xl bg-blue-600 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                            Crea Utente
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

</x-layouts::app>
