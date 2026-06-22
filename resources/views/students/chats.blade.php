<x-layouts::app :title="'Conversazioni di ' . ($student->display_name ?: $student->name)">
    <div class="min-h-full w-full px-6 py-4">

        {{-- INIEZIONE BARRA TABS --}}
        <x-student-tabs :student="$student" :sperimentazione-id="$sperimentazioneId" :active-tab="$activeTab" />

        {{-- TABELLA PURA DELLE CHAT --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <h2 class="mb-4 text-xl font-bold text-slate-900 dark:text-slate-100">
                Chat importate dal log
            </h2>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-900/50 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3">Titolo chat</th>
                            <th class="px-4 py-3">Modello</th>
                            <th class="px-4 py-3">Stato valutazione</th>
                            <th class="px-4 py-3">Tempo totale</th>
                            <th class="px-4 py-3">Interazioni</th>
                            <th class="px-4 py-3">Domande</th>
                            <th class="px-4 py-3">Senza domanda</th>
                            <th class="px-4 py-3">Token utente</th>
                            <th class="px-4 py-3">Token totali</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @forelse ($student->chats as $chat)
                            <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/50">
                                <td class="min-w-56 px-4 py-3 font-medium">
                                    <a href="{{ route('chats.show', $chat) }}" class="text-slate-900 transition hover:text-blue-600 hover:underline dark:text-slate-100 dark:hover:text-blue-400">
                                        {{ $chat->title ?: 'Chat senza titolo' }}
                                    </a>
                                </td>
                                <td class="min-w-48 px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->model_name ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php $myStatus = $chat->evaluationStatusFor(auth()->id()); @endphp
                                    @if ($myStatus === 'valutata')
                                        <span class="inline-block rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">Valutata</span>
                                    @elseif ($myStatus === 'bozza')
                                        <span class="inline-block rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">Incompleta</span>
                                    @else
                                        <span class="inline-block rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-700/50 dark:text-slate-300">Non valutata</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->formatted_time }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->total_student_interactions }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->question_messages_count }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->non_question_messages_count }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->total_student_tokens }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $chat->total_tokens }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Nessuna chat trovata per questo studente.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-layouts::app>
