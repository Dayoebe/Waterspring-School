<?php

namespace App\Events\SchoolConnect;

use App\Models\CommunityConversation;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class UserTyping implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public CommunityConversation $conversation, public User $user) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('school-connect.conversation.'.$this->conversation->id)];
    }

    public function broadcastAs(): string
    {
        return 'user.typing';
    }

    public function broadcastWith(): array
    {
        return ['user_id' => $this->user->id, 'name' => $this->user->name];
    }
}
