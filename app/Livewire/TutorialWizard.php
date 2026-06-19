<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

class TutorialWizard extends Component
{
    public bool $showTutorial = false;

    public function mount(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        // Il tutorial si apre in automatico solo se vengono soddisfatti tutti i requisiti
        if ($user && $this->shouldShowTutorial($user)) {
            $this->showTutorial = true;
        }
    }

    public function finishTutorial(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user && $user->isDocente()) {
            $user->has_seen_tutorial = true;
            $user->save();
        }

        $this->showTutorial = false;
    }

    /**
     * Ascolta il click sul bottone della guida manuale.
     * Per sicurezza, impediamo l'apertura anche manuale se l'utente è un admin.
     */
    #[On('open-tutorial')]
    public function openTutorial(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user && $user->isDocente()) {
            $this->showTutorial = true;
        }
    }

    public function render()
    {
        return view('livewire.tutorial-wizard');
    }

    // --- METODI PRIVATI DI SUPPORTO (Clean Code) ---

    /**
     * Determina se l'utente è idoneo a visualizzare il tutorial.
     * Requisiti: deve essere un docente, validato dall'admin, che non ha ancora visto il wizard.
     */
    private function shouldShowTutorial(\App\Models\User $user): bool
    {
        return $user->isDocente()
            && $user->is_approved
            && !$user->has_seen_tutorial;
    }
}
