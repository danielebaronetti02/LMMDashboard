<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportedInteraction extends Model
{
    protected $fillable = [
        'imported_chat_id',
        'imported_message_id',
        'selected_by',
    ];

    public function chat()
    {
        return $this->belongsTo(ImportedChat::class, 'imported_chat_id');
    }

    public function message()
    {
        return $this->belongsTo(ImportedMessage::class, 'imported_message_id');
    }

    public function selectedBy()
    {
        return $this->belongsTo(User::class, 'selected_by');
    }
}
