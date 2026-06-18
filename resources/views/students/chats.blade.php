<x-layouts::app :title="'Chat di ' . ($student->name ?? 'Studente')">
    <div class="min-h-full w-full px-6 py-4">

        {{-- Intestazione Pagina --}}
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                    Chat dell'utente
                </h1>

                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    {{ filled($student->name) ? $student->name : 'Nome non disponibile' }}
                    —
                    {{ filled($student->email) ? $student->email : 'Email non disponibile' }}
                </p>
            </div>

            <a
                href="{{ route('dashboard') }}"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50"
            >
                Torna alla dashboard
            </a>
        </div>

        {{-- Sezione Chat Avviate --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <h2 class="mb-4 text-xl font-bold text-slate-900 dark:text-slate-100">
                Chat avviate
            </h2>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-900/50 dark:text-slate-300">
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

                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @forelse ($student->chats as $chat)
                            @php
                                $minutes = floor($chat->total_seconds / 60);
                                $seconds = $chat->total_seconds % 60;
                                $formattedTime = $minutes . 'm ' . $seconds . 's';
                            @endphp

                            <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/50">
                                <td class="min-w-56 px-4 py-3 font-medium">
                                    <a
                                        href="{{ route('chats.show', $chat) }}"
                                        class="text-slate-900 transition hover:text-blue-600 hover:underline dark:text-slate-100 dark:hover:text-blue-400"
                                    >
                                        {{ filled($chat->title) ? $chat->title : 'Chat senza titolo' }}
                                    </a>
                                </td>

                                <td class="min-w-48 px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->model_name ?? '—' }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php
                                        // Cerchiamo la valutazione specifica del docente loggato
                                        $myEval = $chat->evaluations->where('evaluated_by', auth()->id())->first();
                                        $myStatus = 'non_valutata';

                                        if ($myEval) {
                                            $isComplete = filled($myEval->soft_skills_score)
                                                       && filled($myEval->hard_skills_score)
                                                       && filled($myEval->prompt_score)
                                                       && filled($myEval->teacher_feedback);

                                            $myStatus = $isComplete ? 'valutata' : 'bozza';
                                        }
                                    @endphp

                                    @if ($myStatus === 'valutata')
                                        <span class="inline-block whitespace-nowrap rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">
                                            Valutata
                                        </span>
                                    @elseif ($myStatus === 'bozza')
                                        <span class="inline-block whitespace-nowrap rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">
                                            Valutazione incompleta
                                        </span>
                                    @else
                                        <span class="inline-block whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-700/50 dark:text-slate-300">
                                            Non valutata
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $formattedTime }}
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->total_student_interactions }}
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->question_messages_count }}
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->non_question_messages_count }}
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->total_student_tokens }}
                                </td>

                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $chat->total_tokens }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Nessuna chat trovata per questo studente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sezione Prompt --}}
        <div class="mt-6">
            <livewire:student-prompt-manager :student-id="$student->id" />
        </div>

    </div>
</x-layouts::app>
