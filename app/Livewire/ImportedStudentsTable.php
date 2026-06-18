<?php

namespace App\Livewire;

use App\Models\ImportedStudent;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class ImportedStudentsTable extends Component
{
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
     * Esegue le query, applica i filtri e collega la classe alla vista HTML
     */
    public function render()
    {
        // 1. Inizia a costruire la query partendo dagli studenti di questo specifico database
        $query = ImportedStudent::query()
            ->where('uploaded_database_id', $this->uploadedDatabaseId)

            // 2. Conta quante chat totali ha questo studente
            ->withCount('chats')

            // 3. Conta quante chat hanno una valutazione COMPLETA da parte del docente attualmente loggato!
            // Conta quante chat hanno una valutazione COMPLETA da parte del docente loggato
            ->withCount([
                'chats as completed_evaluations_count' => function ($query) {
                    $query->whereHas('evaluations', function ($evalQuery) {
                        $evalQuery->where('evaluated_by', Auth::id())
                                  ->whereNotNull('soft_skills_score')
                                  ->whereNotNull('hard_skills_score')
                                  ->whereNotNull('prompt_score')
                                  ->whereNotNull('teacher_feedback')
                                  ->where('teacher_feedback', '!=', '');
                    });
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

        // 6. Restituisce la vista passandole i risultati impaginati
        return view('livewire.imported-students-table', [
            'students' => $query->paginate(10),
        ]);
    }
}
