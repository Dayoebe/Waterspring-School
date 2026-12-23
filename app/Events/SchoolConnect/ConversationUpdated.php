<?php

namespace App\Events\SchoolConnect;

use App\Models\CommunityConversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ConversationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public CommunityConversation $conversation, public int $userId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'school-connect.conversation.updated';
    }

    public function broadcastWith(): array
    {
        return ['conversation_id' => $this->conversation->id, 'last_message_at' => $this->conversation->last_message_at?->toIso8601String()];
    }
}
