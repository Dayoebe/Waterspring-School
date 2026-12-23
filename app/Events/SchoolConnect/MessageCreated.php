<?php

namespace App\Events\SchoolConnect;

use App\Models\CommunityMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public CommunityMessage $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('school-connect.conversation.'.$this->message->conversation_id)];
    }

    public function broadcastAs(): string
    {
        return 'message.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender' => ['id' => $this->message->sender_id, 'name' => $this->message->sender?->name, 'avatar' => $this->message->sender?->profile_photo_url],
            'body' => $this->message->body,
            'reply_to_id' => $this->message->reply_to_id,
            'created_at' => $this->message->created_at?->toIso8601String(),
        ];
    }
}
