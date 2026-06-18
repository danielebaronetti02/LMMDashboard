<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Sperimentazione extends Model
{
    // Diciamo a Laravel il nome esatto della tabella
    protected $table = 'sperimentazioni';

    protected $fillable = [
        'titolo',
        'descrizione',
        'user_id',
    ];

    /**
     * Il docente che ha CREATO questa sperimentazione
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * I docenti con cui questa sperimentazione è CONDIVISA
     */
    public function sharedWith(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sperimentazione_user');
    }

    /**
     * Il database caricato per questa sperimentazione
     */
    public function uploadedDatabase()
    {
        return $this->hasOne(\App\Models\UploadedDatabase::class, 'sperimentazione_id');
    }
}
