<x-layouts::app :title="'Chat di ' . ($student->name ?? 'Studente')">
    <div class="min-h-full w-full px-6 py-4">

        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                    Chat dello studente
                </h1>

                <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ filled($student->name) ? $student->name : 'Nome non disponibile' }}
                    —
                    {{ filled($student->email) ? $student->email : 'Email non disponibile' }}
                </p>
            </div>

            <a
                href="{{ route('dashboard') }}"
                class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                Torna alla dashboard
            </a>
        </div>

        <div class="mb-6">
            <livewire:student-prompt-manager :student-id="$student->id" />
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-neutral-100">
                Chat avviate
            </h2>

            <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-neutral-100 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <tr>
                            <th class="px-4 py-3">Titolo chat</th>
                            <th class="px-4 py-3">Modello</th>
                            <th class="px-4 py-3">Stato valutazione</th>
                            <th class="px-4 py-3">Tempo totale</th>
                            <th class="px-4 py-3">Interazioni utente</th>
                            <th class="px-4 py-3">Domande</th>
                            <th class="px-4 py-3">Messaggi senza domanda</th>
                            <th class="px-4 py-3">Token utente</th>
                            <th class="px-4 py-3">Token totali</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        @forelse ($student->chats as $chat)
                            @php
                                $minutes = floor($chat->total_seconds / 60);
                                $seconds = $chat->total_seconds % 60;
                                $formattedTime = $minutes . 'm ' . $seconds . 's';
                            @endphp

                            <tr class="transition hover:bg-neutral-50 dark:hover:bg-neutral-800/70">
                                <td class="min-w-56 px-4 py-3 font-medium">
                                    <a
                                        href="{{ route('chats.show', $chat) }}"
                                        class="text-neutral-900 transition hover:text-blue-600 hover:underline dark:text-neutral-100 dark:hover:text-blue-400"
                                    >
                                        {{ filled($chat->title) ? $chat->title : 'Chat senza titolo' }}
                                    </a>
                                </td>

                                <td class="min-w-48 px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->model_name ?? '—' }}
                                </td>

                                <td class="px-4 py-3">
                                    @if ($chat->evaluation_status === 'valutazioni_inserite')
                                        <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-950 dark:text-green-300">
                                            Valutazioni inserite
                                        </span>
                                    @elseif ($chat->evaluation_status === 'valutazioni_incomplete')
                                        <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-950 dark:text-yellow-300">
                                            Valutazioni incomplete
                                        </span>
                                    @else
                                        <span class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                                            Non valutata
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $formattedTime }}
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->total_student_interactions }}
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->question_messages_count }}
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->non_question_messages_count }}
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->total_student_tokens }}
                                </td>

                                <td class="px-4 py-3 text-neutral-700 dark:text-neutral-300">
                                    {{ $chat->total_tokens }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">
                                    Nessuna chat trovata per questo studente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-layouts::app>
