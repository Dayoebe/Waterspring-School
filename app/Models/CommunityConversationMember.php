<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityConversationMember extends Model
{
    protected $fillable = ['conversation_id', 'user_id', 'role', 'status', 'notification_level', 'last_read_message_id', 'joined_at', 'muted_until'];

    protected $casts = ['joined_at' => 'datetime', 'muted_until' => 'datetime'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(CommunityConversation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lastReadMessage(): BelongsTo
    {
        return $this->belongsTo(CommunityMessage::class, 'last_read_message_id');
    }
}
