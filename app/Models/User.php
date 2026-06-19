<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;


#[Fillable(['name', 'email', 'password', 'role', 'is_approved', 'has_seen_tutorial'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'has_seen_tutorial' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Verifica se l'utente è un amministratore di sistema
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Verifica se l'utente è un docente
     */
    public function isDocente(): bool
    {
        return $this->role === 'docente';
    }

    /**
     * Le sperimentazioni CREATE da questo docente
     */
    public function sperimentazioniCreate()
    {
        return $this->hasMany(\App\Models\Sperimentazione::class, 'user_id');
    }

    /**
     * Le sperimentazioni CONDIVISE con questo docente da altri
     */
    public function sperimentazioniCondivise()
    {
        return $this->belongsToMany(\App\Models\Sperimentazione::class, 'sperimentazione_user');
    }
}
