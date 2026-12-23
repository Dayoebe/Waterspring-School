<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityMessage extends Model
{
    protected $fillable = ['conversation_id', 'sender_id', 'reply_to_id', 'body', 'kind', 'metadata', 'edited_at', 'deleted_at', 'deleted_by', 'deletion_reason'];

    protected $casts = ['metadata' => 'array', 'edited_at' => 'datetime', 'deleted_at' => 'datetime'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(CommunityConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CommunityMessageAttachment::class, 'message_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityMessageReaction::class, 'message_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(CommunityMessageRead::class, 'message_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommunityReport::class, 'message_id');
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
