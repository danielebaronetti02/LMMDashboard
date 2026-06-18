<?php

namespace App\Livewire;

use App\Models\Sperimentazione;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination; // Usiamo la paginazione per non far esplodere il popup

class ShareSperimentazione extends Component
{
    use WithPagination;

    public int $sperimentazioneId;
    public string $search = ''; // Qui si salva in tempo reale ciò che l'utente digita

    // Se l'utente digita qualcosa, resettiamo la pagina a 1
    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function toggleShare(int $userId)
    {
        $sperimentazione = Sperimentazione::findOrFail($this->sperimentazioneId);

        // Sicurezza extra: solo il proprietario può aggiungere/rimuovere
        if ($sperimentazione->user_id !== Auth::id()) {
            return;
        }

        // Il metodo "toggle" fa tutto da solo: se c'è lo toglie, se non c'è lo aggiunge!
        $sperimentazione->sharedWith()->toggle($userId);
    }

    public function render()
    {
        $sperimentazione = Sperimentazione::findOrFail($this->sperimentazioneId);
        $sharedUserIds = $sperimentazione->sharedWith()->pluck('users.id')->toArray();

        // Cerchiamo i docenti approvati (escludendo noi stessi)
        $usersQuery = User::where('is_approved', 1)
            ->where('id', '!=', Auth::id());

        // Applichiamo la ricerca se c'è del testo
        if (!empty($this->search)) {
            $usersQuery->where(function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        // Prendiamo 5 utenti per pagina così il modale non diventa chilometrico
        $users = $usersQuery->orderBy('name')->paginate(5);

        return view('livewire.share-sperimentazione', [
            'users' => $users,
            'sharedUserIds' => $sharedUserIds,
        ]);
    }
}
