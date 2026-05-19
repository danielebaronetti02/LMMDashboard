<?php

use App\Models\ImportedStudent;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    // Abilita la paginazione di Livewire (i numerini delle pagine in fondo alla tabella)
    use WithPagination;

    // L'ID del database attualmente selezionato
    public int $uploadedDatabaseId;

    // Variabile collegata alla barra di ricerca
    public string $search = '';

    // Colonna di default per l'ordinamento e relativa direzione (ascendente/discendente)
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    /**
     * Viene eseguito quando il componente viene caricato la prima volta.
     * Riceve l'ID del database dalla dashboard.
     */
    public function mount(int $uploadedDatabaseId): void
    {
        $this->uploadedDatabaseId = $uploadedDatabaseId;
    }

    /**
     * "Lifecycle hook" di Livewire: scatta in automatico ogni volta
     * che la variabile $search viene modificata dall'utente.
     * Serve a riportare l'utente alla Pagina 1 quando fa una nuova ricerca.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Gestisce il click sulle intestazioni delle colonne per ordinare i dati.
     */
    public function sortBy(string $field): void
    {
        // Se clicco sulla stessa colonna già attiva, inverto la direzione (da asc a desc o viceversa)
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            // Se clicco su una colonna nuova, la imposto come colonna attiva in ordine ascendente
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        // Dopo aver cambiato l'ordinamento, torno alla Pagina 1
        $this->resetPage();
    }

    /**
     * Passa i dati alla vista (HTML). Viene ricalcolato ad ogni interazione (ricerca, cambio pagina, ordinamento).
     */
    public function with(): array
    {
        // 1. Inizia a costruire la query partendo dagli studenti di questo specifico database
        $query = ImportedStudent::query()
            ->where('uploaded_database_id', $this->uploadedDatabaseId)

            // 2. Conta quante chat totali ha questo studente (crea una colonna virtuale 'chats_count')
            ->withCount('chats')

            // 3. Conta quante di queste chat hanno lo stato "valutazioni_inserite"
            // e salva il numero in una colonna virtuale chiamata 'completed_evaluations_count'
            ->withCount([
                'chats as completed_evaluations_count' => function ($query) {
                    $query->where('evaluation_status', 'valutazioni_inserite');
                },
            ]);

        // 4. Se l'utente ha scritto qualcosa nella barra di ricerca, filtra per nome o email
        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        // 5. Applica l'ordinamento scelto dall'utente
        if ($this->sortField === 'chats_count') {
            $query->orderBy('chats_count', $this->sortDirection);
        } elseif ($this->sortField === 'completed_evaluations_count') {
            $query->orderBy('completed_evaluations_count', $this->sortDirection);
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        // 6. Restituisce i risultati impaginati (10 studenti per pagina)
        return [
            'students' => $query->paginate(10),
        ];
    }
};

?>

<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- HEADER TABELLA E BARRA DI RICERCA --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                Utenti importati
            </h2>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Elenco degli studenti che hanno chattato con i modelli.
            </p>
        </div>

        <div class="w-full md:w-80">
            {{--
                wire:model.live.debounce.300ms:
                Collega questo campo alla variabile PHP $search.
                "live" significa che si aggiorna mentre digiti.
                "debounce.300ms" aspetta che tu smetta di scrivere per 300 millisecondi prima di fare la query,
                per evitare di sovraccaricare il database ad ogni singola lettera premuta.
            --}}
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cerca per nome o email..."
                class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
            >
        </div>
    </div>

    {{-- LA TABELLA DEI DATI --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
        <table class="min-w-full table-fixed text-left text-sm">

            {{-- Intestazioni delle colonne con i pulsanti per l'ordinamento --}}
            <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-900/50 dark:text-slate-300">
                <tr>
                    <th class="w-4/12 px-4 py-3">
                        {{-- Cliccando questo bottone si chiama la funzione sortBy('name') in PHP --}}
                        <button
                            type="button"
                            wire:click="sortBy('name')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Nome
                            {{-- Mostra una freccia in su o in giù se questa è la colonna attualmente ordinata --}}
                            @if ($sortField === 'name')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-4/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('email')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Email
                            @if ($sortField === 'email')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-2/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('chats_count')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Numero chat
                            @if ($sortField === 'chats_count')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-2/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('completed_evaluations_count')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Chat valutate
                            @if ($sortField === 'completed_evaluations_count')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>
                </tr>
            </thead>

            {{-- Corpo della tabella --}}
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                {{-- Cicla gli studenti. Se l'array è vuoto salta alla sezione @empty --}}
                @forelse ($students as $student)
                    <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/50">

                        {{-- Colonna 1: Nome --}}
                        <td class="truncate px-4 py-3 font-medium">
                            <a
                                href="{{ route('students.chats', $student) }}"
                                class="text-slate-900 transition hover:text-blue-600 hover:underline dark:text-slate-100 dark:hover:text-blue-400"
                            >
                                {{--
                                    Logica di "fallback" per il nome:
                                    1. Se c'è un nome, mostralo.
                                    2. Altrimenti, se c'è un ID anonimo, mostra quello.
                                    3. Altrimenti, se c'è un'email, taglia tutto quello che c'è dopo la "@" e mostra la prima parte.
                                    4. Se non c'è nulla di tutto questo, mostra un trattino '—'.
                                --}}
                                {{ filled($student->name)
                                    ? $student->name
                                    : (filled($student->anonymous_id)
                                        ? $student->anonymous_id
                                        : (filled($student->email)
                                            ? str($student->email)->before('@')
                                            : '—')) }}
                            </a>
                        </td>

                        {{-- Colonna 2: Email --}}
                        <td class="truncate px-4 py-3">
                            <a
                                href="{{ route('students.chats', $student) }}"
                                class="text-slate-600 transition hover:text-blue-600 hover:underline dark:text-slate-300 dark:hover:text-blue-400"
                            >
                                {{ filled($student->email) ? $student->email : '—' }}
                            </a>
                        </td>

                        {{-- Colonna 3: Badge col Numero Totale di Chat --}}
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">
                                {{ $student->chats_count }}
                            </span>
                        </td>

                        {{-- Colonna 4: Badge Rapporto Valutazioni --}}
                        <td class="px-4 py-3">
                            @php
                                // Verifica se lo studente ha almeno una chat E se le chat valutate sono uguali alle chat totali
                                $allEvaluated = $student->chats_count > 0
                                    && $student->completed_evaluations_count === $student->chats_count;
                            @endphp

                            {{-- Se tutto è stato valutato, il badge diventa verde. Altrimenti resta giallo. --}}
                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $allEvaluated
                                        ? 'bg-green-50 text-green-700 dark:bg-green-900/50 dark:text-green-300'
                                        : 'bg-yellow-50 text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300'
                                    }}"
                            >
                                {{ $student->completed_evaluations_count }}/{{ $student->chats_count }}
                            </span>
                        </td>

                    </tr>
                @empty
                    {{-- Cosa mostrare se la ricerca o il database non restituiscono nessuno studente --}}
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                            Nessun utente trovato.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

    {{-- SEZIONE PAGINAZIONE --}}
    {{-- Genera automaticamente i bottoni "Precedente", "1", "2", "3", "Successivo" forniti da Laravel --}}
    <div class="mt-4">
        {{ $students->links() }}
    </div>
</div>
