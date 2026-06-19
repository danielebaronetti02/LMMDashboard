<?php

namespace App\Livewire;

use App\Models\ImportedStudent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ImportedStudentsTable extends Component
{
    use WithPagination;

    public int $uploadedDatabaseId;
    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    public function mount(int $uploadedDatabaseId): void
    {
        $this->uploadedDatabaseId = $uploadedDatabaseId;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    /**
     * CLEAN CODE: Il metodo render ora è snello e delegato.
     * Si legge in modo lineare: costruisci -> cerca -> ordina -> restituisci.
     */
    public function render()
    {
        $query = $this->buildBaseQuery();

        $this->applySearch($query);
        $this->applySorting($query);

        return view('livewire.imported-students-table', [
            'students' => $query->paginate(10),
        ]);
    }

    // --- METODI PRIVATI DI SUPPORTO ---

    /**
     * Inizializza la query e i contatori.
     * Uso di Arrow Functions (fn) per un codice più compatto e leggibile.
     */
    private function buildBaseQuery(): Builder
    {
        return ImportedStudent::query()
            ->where('uploaded_database_id', $this->uploadedDatabaseId)
            ->withCount('chats')
            ->withCount([
                'chats as completed_evaluations_count' => fn ($query) => clone $query->whereHas('evaluations', fn ($evalQuery) =>
                    $evalQuery->where('evaluated_by', Auth::id())
                        ->whereNotNull('soft_skills_score')
                        ->whereNotNull('hard_skills_score')
                        ->whereNotNull('prompt_score')
                        ->whereNotNull('teacher_feedback')
                        ->where('teacher_feedback', '!=', '')
                ),
            ]);
    }

    /**
     * Applica il filtro testuale se l'utente ha digitato qualcosa
     */
    private function applySearch(Builder $query): void
    {
        // 'blank()' è un helper di Laravel molto più elegante di !== ''
        if (blank($this->search)) {
            return;
        }

        $query->where(function ($q) {
            $q->where('name', 'like', '%' . $this->search . '%')
              ->orWhere('email', 'like', '%' . $this->search . '%');
        });
    }

    private function applySorting(Builder $query): void
    {
        $query->orderBy($this->sortField, $this->sortDirection);
    }
}
