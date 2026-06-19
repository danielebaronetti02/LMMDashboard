<?php

namespace App\Livewire;

use App\Models\Sperimentazione;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ShareSperimentazione extends Component
{
    use WithPagination;

    public int $sperimentazioneId;
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleShare(int $userId): void
    {
        $sperimentazione = $this->getSperimentazione();

        $this->authorizeOwnership($sperimentazione);

        // Il metodo "toggle" aggiunge l'ID se manca, lo rimuove se è già presente
        $sperimentazione->sharedWith()->toggle($userId);
    }

    /**
     * CLEAN CODE: Il metodo render delega la logica di business.
     */
    public function render()
    {
        $sperimentazione = $this->getSperimentazione();
        $sharedUserIds = $sperimentazione->sharedWith()->pluck('users.id')->toArray();

        $query = $this->buildBaseQuery();
        $this->applySearch($query);

        return view('livewire.share-sperimentazione', [
            'users'         => $query->paginate(5),
            'sharedUserIds' => $sharedUserIds,
        ]);
    }

    // --- METODI PRIVATI DI SUPPORTO ---

    private function getSperimentazione(): Sperimentazione
    {
        return Sperimentazione::findOrFail($this->sperimentazioneId);
    }

    private function authorizeOwnership(Sperimentazione $sperimentazione): void
    {
        abort_if(
            $sperimentazione->user_id !== Auth::id(),
            403,
            'Azione non consentita: solo il creatore può modificare le condivisioni.'
        );
    }

    private function buildBaseQuery(): Builder
    {
        return User::query()
            ->where('is_approved', true)
            ->where('id', '!=', Auth::id())
            // CLEAN CODE: Escludiamo esplicitamente gli admin dalla lista
            ->where(function ($query) {
                $query->where('role', '!=', 'admin')
                      ->orWhereNull('role'); // Copre il caso in cui i docenti abbiano il campo role vuoto
            })
            ->orderBy('name');
    }

    private function applySearch(Builder $query): void
    {
        if (blank($this->search)) {
            return;
        }

        $query->where(fn ($q) =>
            $q->where('name', 'like', '%' . $this->search . '%')
              ->orWhere('email', 'like', '%' . $this->search . '%')
        );
    }
}
