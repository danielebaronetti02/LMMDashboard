<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportedMessage extends Model
{
    protected $fillable = [
        'imported_chat_id',
        'external_message_id',
        'parent_external_message_id',
        'role',
        'content',
        'sent_at',
        'position',
        'token_estimate',
        'has_question',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'has_question' => 'boolean',
    ];

    public function chat()
    {
        return $this->belongsTo(ImportedChat::class, 'imported_chat_id');
    }
}
