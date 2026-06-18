<x-layouts::app title="In attesa di approvazione">

    <div class="flex min-h-screen items-center justify-center px-6 py-10">

        <div class="w-full max-w-md">

            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-lg transition dark:border-slate-700 dark:bg-slate-900">

                {{-- Icona --}}
                <div class="mb-6 flex justify-center">
                    <div class="rounded-full bg-yellow-100 p-4 dark:bg-yellow-900/30">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-9 w-9 text-yellow-600 dark:text-yellow-500"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                {{-- Titolo --}}
                <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                    Account in revisione
                </h1>

                {{-- Descrizione --}}
                <p class="mt-4 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    La tua registrazione è andata a buon fine.<br>
                    Prima di poter accedere, un amministratore deve approvare il tuo account.
                </p>

                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    Riprova ad accedere più tardi.
                </p>

                {{-- Divider --}}
                <div class="my-8 border-t border-slate-200 dark:border-slate-700"></div>

                {{-- Logout --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Esci e torna al Login
                    </button>
                </form>

            </div>

        </div>

    </div>

</x-layouts::app>
