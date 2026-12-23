<?php

namespace App\Services\SchoolConnect;

use App\Models\CommunityMessage;
use App\Models\CommunityNotification;
use App\Models\CommunityUserSetting;

class SchoolConnectNotificationService
{
    public function notifyNewMessage(CommunityMessage $message): void
    {
        $conversation = $message->conversation;
        $conversation->activeMembers()->where('user_id', '!=', $message->sender_id)->with('user')->get()
            ->each(function ($membership) use ($message, $conversation): void {
                if ($membership->notification_level === 'muted' || $membership->muted_until?->isFuture()) {
                    return;
                }
                $settings = CommunityUserSetting::query()->firstOrCreate(
                    ['school_id' => $conversation->school_id, 'user_id' => $membership->user_id],
                    [
                        'notify_private_messages' => true,
                        'notify_group_messages' => true,
                        'notify_mentions' => true,
                        'notify_announcements' => true,
                        'push_enabled' => true,
                        'allow_private_messages' => true,
                    ]
                );
                $enabled = match ($conversation->type) {
                    'private' => $settings->notify_private_messages,
                    'announcement' => $settings->notify_announcements,
                    default => $settings->notify_group_messages,
                };
                if (! $enabled) {
                    return;
                }
                CommunityNotification::query()->create([
                    'school_id' => $conversation->school_id, 'user_id' => $membership->user_id,
                    'conversation_id' => $conversation->id, 'message_id' => $message->id,
                    'type' => $conversation->type === 'announcement' ? 'announcement' : 'message',
                    'title' => $conversation->name ?: $message->sender?->name ?: 'School Connect',
                    'body' => str($message->body ?: 'Sent an attachment')->limit(180),
                ]);
            });
    }
}
