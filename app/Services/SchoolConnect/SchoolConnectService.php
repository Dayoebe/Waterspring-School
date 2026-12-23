<?php

namespace App\Services\SchoolConnect;

use App\Events\SchoolConnect\ConversationUpdated;
use App\Events\SchoolConnect\MessageCreated;
use App\Models\CommunityConversation;
use App\Models\CommunityMessage;
use App\Models\CommunityMessageReaction;
use App\Models\CommunityMessageRead;
use App\Models\CommunityReport;
use App\Models\User;
use App\Services\AuditTrail;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SchoolConnectService
{
    public function __construct(private SchoolConnectAccess $access, private SchoolConnectMediaService $media) {}

    public function startPrivate(User $actor, User $recipient): CommunityConversation
    {
        if (! $this->access->canStartPrivate($actor, $recipient)) {
            throw new DomainException('This private conversation is not permitted by the school communication policy.');
        }
        $ids = collect([$actor->id, $recipient->id])->sort()->values();
        $key = $ids->implode(':');

        return DB::transaction(function () use ($actor, $recipient, $key): CommunityConversation {
            $conversation = CommunityConversation::query()->withTrashed()->firstOrCreate(
                ['school_id' => $actor->school_id, 'direct_key' => $key],
                ['type' => 'private', 'created_by' => $actor->id, 'posting_policy' => 'members', 'status' => 'active']
            );
            if ($conversation->trashed()) {
                $conversation->restore();
            }
            $conversation->members()->upsert([
                ['conversation_id' => $conversation->id, 'user_id' => $actor->id, 'role' => 'member', 'status' => 'active', 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()],
                ['conversation_id' => $conversation->id, 'user_id' => $recipient->id, 'role' => 'member', 'status' => 'active', 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ], ['conversation_id', 'user_id'], ['status', 'updated_at']);

            return $conversation->fresh();
        });
    }

    /** @param array<int, UploadedFile> $uploads */
    public function send(User $sender, CommunityConversation $conversation, ?string $body, array $uploads = [], ?int $replyToId = null): CommunityMessage
    {
        if (! $this->access->canPost($sender, $conversation)) {
            throw new DomainException('You cannot post in this conversation.');
        }
        $body = trim((string) $body);
        if ($body === '' && $uploads === []) {
            throw new DomainException('Write a message or attach a file.');
        }
        if (mb_strlen($body) > config('school-connect.max_message_length')) {
            throw new DomainException('The message is too long.');
        }
        $reply = $replyToId ? $conversation->messages()->whereNull('deleted_at')->findOrFail($replyToId) : null;

        $message = DB::transaction(function () use ($sender, $conversation, $body, $uploads, $reply): CommunityMessage {
            $message = $conversation->messages()->create(['sender_id' => $sender->id, 'reply_to_id' => $reply?->id, 'body' => $body ?: null]);
            foreach ($uploads as $index => $upload) {
                $this->media->attach($message, $upload, $sender, $index);
            }
            $conversation->forceFill(['last_message_at' => now()])->save();
            $this->markRead($sender, $conversation, $message);

            return $message->load(['sender', 'replyTo.sender', 'attachments.mediaAsset', 'reactions.user']);
        });
        broadcast(new MessageCreated($message))->toOthers();
        $this->broadcastConversationUpdated($conversation, $sender);
        app(SchoolConnectNotificationService::class)->notifyNewMessage($message);

        return $message;
    }

    public function markRead(User $user, CommunityConversation $conversation, ?CommunityMessage $through = null): void
    {
        abort_unless($this->access->canView($user, $conversation), 403);
        $through ??= $conversation->messages()->latest('id')->first();
        if (! $through) {
            return;
        }
        $conversation->members()->where('user_id', $user->id)->update(['last_read_message_id' => $through->id]);
        $conversation->messages()->where('id', '<=', $through->id)->where('sender_id', '!=', $user->id)
            ->select('id')->chunkById(250, function ($messages) use ($user): void {
                CommunityMessageRead::query()->insertOrIgnore($messages->map(fn ($message) => [
                    'message_id' => $message->id,
                    'user_id' => $user->id,
                    'read_at' => now(),
                ])->all());
            });
        CommunityMessageRead::query()->updateOrCreate(['message_id' => $through->id, 'user_id' => $user->id], ['read_at' => now()]);
    }

    public function react(User $user, CommunityMessage $message, string $reaction): void
    {
        abort_unless($this->access->canView($user, $message->conversation), 403);
        if (! in_array($reaction, config('school-connect.reactions'), true)) {
            throw new DomainException('Unsupported reaction.');
        }
        $existing = CommunityMessageReaction::query()->where(['message_id' => $message->id, 'user_id' => $user->id, 'reaction' => $reaction]);
        $existing->exists() ? $existing->delete() : CommunityMessageReaction::query()->create(['message_id' => $message->id, 'user_id' => $user->id, 'reaction' => $reaction]);
    }

    public function edit(User $user, CommunityMessage $message, string $body): void
    {
        abort_unless($message->sender_id === $user->id && $this->access->canView($user, $message->conversation), 403);
        if ($message->created_at->lt(now()->subMinutes(config('school-connect.edit_window_minutes')))) {
            throw new DomainException('The message editing window has closed.');
        }
        $message->update(['body' => trim($body), 'edited_at' => now()]);
        $this->broadcastConversationUpdated($message->conversation, $user);
    }

    public function delete(User $user, CommunityMessage $message): void
    {
        $canModerate = $user->can('moderate school connect') && (int) $user->school_id === (int) $message->conversation->school_id;
        abort_unless(($message->sender_id === $user->id && $this->access->canView($user, $message->conversation)) || $canModerate, 403);
        $message->update(['deleted_at' => now(), 'deleted_by' => $user->id, 'deletion_reason' => $canModerate && $message->sender_id !== $user->id ? 'moderated' : 'sender_deleted', 'body' => null]);
        $this->broadcastConversationUpdated($message->conversation, $user);
    }

    public function report(User $user, CommunityMessage $message, string $reason, ?string $details): CommunityReport
    {
        abort_unless($this->access->canView($user, $message->conversation), 403);
        $report = CommunityReport::query()->firstOrCreate(['message_id' => $message->id, 'reported_by' => $user->id], ['school_id' => $user->school_id, 'reason' => $reason, 'details' => $details, 'status' => 'open']);
        app(AuditTrail::class)->record($user->school_id, 'school_connect', 'message.reported', 'A School Connect message was reported for review.', $report, metadata: ['conversation_id' => $message->conversation_id], actor: $user);

        return $report;
    }

    private function broadcastConversationUpdated(CommunityConversation $conversation, User $actor): void
    {
        $conversation->activeMembers()->where('user_id', '!=', $actor->id)->pluck('user_id')
            ->each(fn ($userId) => broadcast(new ConversationUpdated($conversation->fresh(), (int) $userId))->toOthers());
    }
}
