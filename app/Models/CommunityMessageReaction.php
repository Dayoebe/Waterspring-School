<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityMessageReaction extends Model
{
    protected $fillable = ['message_id', 'user_id', 'reaction'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(CommunityMessage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
