<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ImportedStudent extends Model
{
    protected $fillable = [
        'uploaded_database_id',
        'external_user_id',
        'anonymous_id',
        'name',
        'email',
    ];

    /**
     * Accessor per ottenere il nome formattato dello studente in modo pulito.
     */
    protected function displayName(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (filled($this->name)) {
                    return $this->name;
                }

                if (filled($this->anonymous_id)) {
                    return $this->anonymous_id;
                }

                if (filled($this->email)) {
                    return (string) str($this->email)->before('@');
                }

                return '—';
            }
        );
    }

    public function uploadedDatabase()
    {
        return $this->belongsTo(UploadedDatabase::class);
    }

    public function chats()
    {
        return $this->hasMany(ImportedChat::class, 'imported_student_id');
    }

    public function prompt()
    {
        return $this->hasOne(StudentPrompt::class, 'imported_student_id');
    }

    // Calcola in tempo reale quante chat ha valutato il professore attualmente loggato
    public function getEvaluatedChatsCountAttribute(): int
    {
        return $this->chats()->whereHas('evaluations', function ($query) {

            // 2. SOSTITUITO "auth()->id()" con la Facade ufficiale "Auth::id()"
            $query->where('evaluated_by', Auth::id())
                  ->whereNotNull('soft_skills_score')
                  ->whereNotNull('hard_skills_score');
        })->count();
    }
}
