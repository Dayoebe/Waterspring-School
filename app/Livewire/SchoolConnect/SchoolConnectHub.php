<?php

namespace App\Livewire\SchoolConnect;

use App\Events\SchoolConnect\UserTyping;
use App\Models\CommunityConversation;
use App\Models\CommunityNotification;
use App\Models\CommunityUserSetting;
use App\Models\User;
use App\Services\SchoolConnect\SchoolConnectAccess;
use App\Services\SchoolConnect\SchoolConnectProvisioner;
use App\Services\SchoolConnect\SchoolConnectService;
use DomainException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

class SchoolConnectHub extends Component
{
    use WithFileUploads;

    public ?int $selectedConversationId = null;

    public string $message = '';

    public array $attachments = [];

    public string $search = '';

    public string $filter = 'all';

    public int $messageLimit = 40;

    public ?int $replyToId = null;

    public string $newConversationSearch = '';

    public bool $showNewConversation = false;

    public bool $showInfo = false;

    public bool $showPreferences = false;

    public bool $notifyPrivateMessages = true;

    public bool $notifyGroupMessages = true;

    public bool $notifyMentions = true;

    public bool $notifyAnnouncements = true;

    public bool $pushEnabled = true;

    public bool $allowPrivateMessages = true;

    public ?int $editingMessageId = null;

    public string $editingMessageBody = '';

    public ?int $reportMessageId = null;

    public string $reportReason = 'inappropriate';

    public string $reportDetails = '';

    public string $typingName = '';

    public function mount(SchoolConnectAccess $access, SchoolConnectProvisioner $provisioner): void
    {
        $user = auth()->user();
        abort_unless($user && $access->canAccess($user), 403);
        $settings = CommunityUserSetting::query()->firstOrCreate(
            ['school_id' => $user->school_id, 'user_id' => $user->id],
            [
                'notify_private_messages' => true,
                'notify_group_messages' => true,
                'notify_mentions' => true,
                'notify_announcements' => true,
                'push_enabled' => true,
                'allow_private_messages' => ! $user->hasRole('student'),
            ]
        );
        $this->notifyPrivateMessages = $settings->notify_private_messages;
        $this->notifyGroupMessages = $settings->notify_group_messages;
        $this->notifyMentions = $settings->notify_mentions;
        $this->notifyAnnouncements = $settings->notify_announcements;
        $this->pushEnabled = $settings->push_enabled;
        $this->allowPrivateMessages = $settings->allow_private_messages;
        if ($user->can('manage school connect') && CommunityConversation::query()->where('school_id', $user->school_id)->doesntExist()) {
            $provisioner->provisionSchool((int) $user->school_id, $user);
        }
        $this->selectedConversationId = $this->conversations->first()?->id;
        if ($this->selectedConversationId) {
            $this->markRead();
        }
    }

    public function getListeners(): array
    {
        $listeners = [
            'echo-private:App.Models.User.'.auth()->id().',school-connect.conversation.updated' => 'conversationUpdated',
        ];

        return $this->selectedConversationId
            ? $listeners + [
                "echo-private:school-connect.conversation.{$this->selectedConversationId},message.created" => 'incomingMessage',
                "echo-private:school-connect.conversation.{$this->selectedConversationId},user.typing" => 'userTyping',
            ]
            : $listeners;
    }

    public function incomingMessage(): void
    {
        unset($this->conversationMessages, $this->conversations);
        $this->markRead();
        $this->dispatch('school-connect-message-received');
    }

    public function conversationUpdated(array $event): void
    {
        unset($this->conversations);
        if ((int) ($event['conversation_id'] ?? 0) === $this->selectedConversationId) {
            unset($this->conversationMessages);
            $this->markRead();
        }
    }

    public function userTyping(array $event): void
    {
        if ((int) ($event['user_id'] ?? 0) !== (int) auth()->id()) {
            $this->typingName = (string) ($event['name'] ?? 'Someone');
            $this->dispatch('school-connect-clear-typing');
        }
    }

    #[Computed]
    public function conversations()
    {
        $user = auth()->user();

        return CommunityConversation::query()->visibleTo($user)
            ->with(['activeMembers.user.roles'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $user->id)
                ->whereNull('deleted_at')->whereDoesntHave('reads', fn ($reads) => $reads->where('user_id', $user->id))])
            ->when($this->search, fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', '%'.$this->search.'%')
                ->orWhereHas('activeMembers.user', fn ($users) => $users->where('name', 'like', '%'.$this->search.'%'))
                ->orWhereHas('messages', fn ($messages) => $messages->whereNull('deleted_at')->where('body', 'like', '%'.$this->search.'%'))))
            ->when($this->filter === 'unread', fn ($q) => $q->whereHas('messages', fn ($messages) => $messages->where('sender_id', '!=', $user->id)->whereDoesntHave('reads', fn ($reads) => $reads->where('user_id', $user->id))))
            ->when(in_array($this->filter, ['private', 'group', 'announcement']), fn ($q) => $q->where('type', $this->filter))
            ->orderByDesc('last_message_at')->orderBy('name')->get();
    }

    #[Computed]
    public function selectedConversation(): ?CommunityConversation
    {
        if (! $this->selectedConversationId) {
            return null;
        }

        return CommunityConversation::query()->visibleTo(auth()->user())->with(['activeMembers.user.roles', 'avatar'])->find($this->selectedConversationId);
    }

    #[Computed]
    public function conversationMessages()
    {
        if (! $this->selectedConversation) {
            return collect();
        }

        return $this->selectedConversation->messages()->with(['sender', 'replyTo.sender', 'attachments.mediaAsset', 'reactions.user', 'reads'])
            ->latest('id')->limit($this->messageLimit)->get()->reverse()->values();
    }

    #[Computed]
    public function privateCandidates()
    {
        $user = auth()->user();
        if ($user->hasRole('student')) {
            return collect();
        }
        $access = app(SchoolConnectAccess::class);

        return User::query()->where('school_id', $user->school_id)->where('id', '!=', $user->id)->where('locked', false)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['parent', 'teacher', 'principal', 'admin', 'super-admin', 'super_admin']))
            ->when($this->newConversationSearch, fn ($q) => $q->where('name', 'like', '%'.$this->newConversationSearch.'%'))
            ->orderBy('name')->limit(40)->get()->filter(fn (User $candidate) => $access->canStartPrivate($user, $candidate))->values();
    }

    public function selectConversation(int $id): void
    {
        CommunityConversation::query()->visibleTo(auth()->user())->findOrFail($id);
        $this->selectedConversationId = $id;
        $this->messageLimit = 40;
        $this->replyToId = null;
        $this->showInfo = false;
        unset($this->selectedConversation, $this->conversationMessages, $this->conversations);
        $this->markRead();
        $this->dispatch('school-connect-conversation-selected');
    }

    public function startPrivate(int $userId, SchoolConnectService $service): void
    {
        $recipient = User::query()->where('school_id', auth()->user()->school_id)->findOrFail($userId);
        try {
            $conversation = $service->startPrivate(auth()->user(), $recipient);
            $this->showNewConversation = false;
            unset($this->conversations);
            $this->selectConversation($conversation->id);
        } catch (DomainException $exception) {
            $this->addError('newConversation', $exception->getMessage());
        }
    }

    public function sendMessage(SchoolConnectService $service): void
    {
        $this->validate(['message' => ['nullable', 'string', 'max:'.config('school-connect.max_message_length')], 'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx,txt', 'max:'.config('school-connect.max_attachment_kilobytes')]]);
        $user = auth()->user();
        $key = 'school-connect:send:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, config('school-connect.messages_per_minute'))) {
            $this->addError('message', 'You are sending messages too quickly. Please wait a moment.');

            return;
        }
        RateLimiter::hit($key, 60);
        try {
            $service->send($user, $this->selectedConversation, $this->message, $this->attachments, $this->replyToId);
            $this->reset(['message', 'attachments', 'replyToId']);
            unset($this->conversationMessages, $this->conversations);
            $this->dispatch('school-connect-message-sent');
        } catch (DomainException $exception) {
            $this->addError('message', $exception->getMessage());
        }
    }

    public function typing(): void
    {
        if ($this->selectedConversation && RateLimiter::attempt('school-connect:typing:'.auth()->id(), 10, fn () => true, 10)) {
            broadcast(new UserTyping($this->selectedConversation, auth()->user()))->toOthers();
        }
    }

    public function react(int $messageId, string $reaction, SchoolConnectService $service): void
    {
        $service->react(auth()->user(), $this->selectedConversation->messages()->findOrFail($messageId), $reaction);
        unset($this->conversationMessages);
    }

    public function prepareReply(int $messageId): void
    {
        $this->selectedConversation->messages()->findOrFail($messageId);
        $this->replyToId = $messageId;
    }

    public function prepareEdit(int $messageId): void
    {
        $message = $this->selectedConversation->messages()->where('sender_id', auth()->id())->whereNull('deleted_at')->findOrFail($messageId);
        $this->editingMessageId = $message->id;
        $this->editingMessageBody = (string) $message->body;
    }

    public function saveEdit(SchoolConnectService $service): void
    {
        $this->validate(['editingMessageBody' => ['required', 'string', 'max:'.config('school-connect.max_message_length')]]);
        try {
            $service->edit(auth()->user(), $this->selectedConversation->messages()->findOrFail($this->editingMessageId), $this->editingMessageBody);
            $this->reset(['editingMessageId', 'editingMessageBody']);
            unset($this->conversationMessages);
        } catch (DomainException $exception) {
            $this->addError('editingMessageBody', $exception->getMessage());
        }
    }

    public function deleteMessage(int $messageId, SchoolConnectService $service): void
    {
        $service->delete(auth()->user(), $this->selectedConversation->messages()->findOrFail($messageId));
        unset($this->conversationMessages, $this->conversations);
    }

    public function savePreferences(): void
    {
        CommunityUserSetting::query()->updateOrCreate(
            ['school_id' => auth()->user()->school_id, 'user_id' => auth()->id()],
            [
                'notify_private_messages' => $this->notifyPrivateMessages,
                'notify_group_messages' => $this->notifyGroupMessages,
                'notify_mentions' => $this->notifyMentions,
                'notify_announcements' => $this->notifyAnnouncements,
                'push_enabled' => $this->pushEnabled,
                'allow_private_messages' => auth()->user()->hasRole('student') ? false : $this->allowPrivateMessages,
            ]
        );
        $this->showPreferences = false;
        session()->flash('success', 'School Connect preferences updated.');
    }

    public function loadOlder(): void
    {
        $this->messageLimit += 40;
        unset($this->conversationMessages);
    }

    public function prepareReport(int $messageId): void
    {
        $this->selectedConversation->messages()->findOrFail($messageId);
        $this->reportMessageId = $messageId;
    }

    public function submitReport(SchoolConnectService $service): void
    {
        $validated = $this->validate(['reportReason' => ['required', Rule::in(['inappropriate', 'bullying', 'spam', 'privacy', 'other'])], 'reportDetails' => ['nullable', 'string', 'max:1000']]);
        $service->report(auth()->user(), $this->selectedConversation->messages()->findOrFail($this->reportMessageId), $validated['reportReason'], $validated['reportDetails']);
        $this->reset(['reportMessageId', 'reportDetails']);
        session()->flash('success', 'Your report was sent to the school moderation team.');
    }

    public function markRead(): void
    {
        if ($this->selectedConversation) {
            app(SchoolConnectService::class)->markRead(auth()->user(), $this->selectedConversation);
            CommunityNotification::query()->where('user_id', auth()->id())->where('conversation_id', $this->selectedConversationId)->whereNull('read_at')->update(['read_at' => now()]);
        }
    }

    public function displayName(CommunityConversation $conversation): string
    {
        if ($conversation->type !== 'private') {
            return $conversation->name ?: 'Conversation';
        }

        return $conversation->activeMembers->first(fn ($member) => $member->user_id !== auth()->id())?->user?->name ?: 'Private conversation';
    }

    public function render()
    {
        return view('livewire.school-connect.school-connect-hub', ['canPost' => $this->selectedConversation ? app(SchoolConnectAccess::class)->canPost(auth()->user(), $this->selectedConversation) : false])
            ->layout('layouts.dashboard', ['title' => 'School Connect', 'description' => 'Secure school community messaging']);
    }
}
