<?php

namespace App\Livewire\SchoolConnect;

use App\Models\CommunityConversation;
use App\Models\CommunityMessage;
use App\Models\CommunityModerationAction;
use App\Models\CommunityReport;
use App\Models\CommunityUserSetting;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\ManagedMediaService;
use App\Services\SchoolConnect\SchoolConnectProvisioner;
use App\Support\ContentVisibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class ManageSchoolConnect extends Component
{
    use WithFileUploads;

    public string $tab = 'overview';

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $type = 'group';

    public string $postingPolicy = 'members';

    public bool $studentsEnabled = false;

    public ?int $retentionDays = null;

    public $groupImage;

    public ?int $memberConversationId = null;

    public string $memberSearch = '';

    public ?int $suspendUserId = null;

    public int $suspendDays = 7;

    public string $moderationReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage school connect'), 403);
    }

    public function provision(SchoolConnectProvisioner $provisioner): void
    {
        $result = $provisioner->provisionSchool((int) auth()->user()->school_id, auth()->user());
        session()->flash('success', "Provisioning complete: {$result['groups']} groups checked and {$result['members']} verified parents synchronised.");
    }

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'description', 'groupImage']);
        $this->type = 'group';
        $this->postingPolicy = 'members';
        $this->studentsEnabled = false;
        $this->retentionDays = config('school-connect.default_retention_days');
        if (! $id) {
            return;
        }
        $group = CommunityConversation::query()->where('school_id', auth()->user()->school_id)->findOrFail($id);
        $this->editingId = $group->id;
        $this->name = (string) $group->name;
        $this->description = (string) $group->description;
        $this->type = $group->type;
        $this->postingPolicy = $group->posting_policy;
        $this->studentsEnabled = $group->students_enabled;
        $this->retentionDays = $group->retention_days;
    }

    public function save(ManagedMediaService $media): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(['group', 'announcement'])], 'postingPolicy' => ['required', Rule::in(['members', 'staff', 'admins'])],
            'studentsEnabled' => ['boolean'], 'retentionDays' => ['nullable', 'integer', 'min:30', 'max:3650'],
            'groupImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        DB::transaction(function () use ($data, $media): void {
            $group = $this->editingId ? CommunityConversation::query()->where('school_id', auth()->user()->school_id)->findOrFail($this->editingId) : new CommunityConversation(['school_id' => auth()->user()->school_id, 'created_by' => auth()->id()]);
            $old = $group->exists ? $group->only(['name', 'description', 'type', 'posting_policy', 'students_enabled', 'retention_days']) : null;
            $group->fill(['name' => $data['name'], 'description' => $data['description'], 'type' => $data['type'], 'posting_policy' => $data['postingPolicy'], 'students_enabled' => $data['studentsEnabled'], 'retention_days' => $data['retentionDays'], 'status' => $group->status ?: 'active']);
            if ($this->groupImage) {
                $group->avatar_media_asset_id = $media->storePrivate($this->groupImage, auth()->user(), 'school_connect_group_avatar', ContentVisibility::SCHOOL)->id;
            }
            $group->save();
            $group->members()->updateOrCreate(['user_id' => auth()->id()], ['role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
            app(AuditTrail::class)->record(auth()->user()->school_id, 'school_connect', $old ? 'group.updated' : 'group.created', $old ? 'A School Connect group was updated.' : 'A School Connect group was created.', $group, $old, $group->fresh()->only(['name', 'description', 'type', 'posting_policy', 'students_enabled', 'retention_days']), actor: auth()->user());
        });
        $this->reset(['editingId', 'name', 'description', 'groupImage']);
        session()->flash('success', 'Conversation saved.');
    }

    public function setStatus(int $id, string $status): void
    {
        abort_unless(in_array($status, ['active', 'archived'], true), 422);
        $group = CommunityConversation::query()->where('school_id', auth()->user()->school_id)->findOrFail($id);
        $group->update(['status' => $status]);
        app(AuditTrail::class)->record($group->school_id, 'school_connect', 'group.'.$status, 'A School Connect group status changed.', $group, metadata: ['status' => $status], actor: auth()->user());
    }

    public function deleteGroup(int $id): void
    {
        $group = CommunityConversation::query()->where('school_id', auth()->user()->school_id)->where('type', '!=', 'private')->findOrFail($id);
        abort_if($group->messages()->exists(), 422, 'Archive groups with message history instead of deleting them.');
        $group->delete();
        app(AuditTrail::class)->record($group->school_id, 'school_connect', 'group.deleted', 'An empty School Connect group was deleted.', $group, actor: auth()->user());
    }

    public function addMember(int $conversationId, int $userId): void
    {
        $group = CommunityConversation::query()->where('school_id', auth()->user()->school_id)->where('type', '!=', 'private')->findOrFail($conversationId);
        $user = User::query()->where('school_id', auth()->user()->school_id)->findOrFail($userId);
        abort_if($user->hasRole('student') && ! $group->students_enabled, 422, 'Students are disabled for this group.');
        $group->members()->updateOrCreate(['user_id' => $user->id], ['role' => 'member', 'status' => 'active', 'joined_at' => now()]);
    }

    public function removeMember(int $conversationId, int $userId): void
    {
        $group = CommunityConversation::query()->where('school_id', auth()->user()->school_id)->findOrFail($conversationId);
        $group->members()->where('user_id', $userId)->where('role', '!=', 'owner')->update(['status' => 'removed']);
    }

    public function makeAdmin(int $conversationId, int $userId): void
    {
        CommunityConversation::query()->where('school_id', auth()->user()->school_id)->findOrFail($conversationId)
            ->members()->where('user_id', $userId)->where('status', 'active')->update(['role' => 'admin']);
    }

    public function resolveReport(int $reportId, string $resolution): void
    {
        $this->validate(['moderationReason' => ['required', 'string', 'min:5', 'max:1000']]);
        abort_unless(in_array($resolution, ['dismissed', 'message_removed'], true), 422);
        DB::transaction(function () use ($reportId, $resolution): void {
            $report = CommunityReport::query()->where('school_id', auth()->user()->school_id)->with('message.conversation')->lockForUpdate()->findOrFail($reportId);
            if ($resolution === 'message_removed') {
                $report->message->update(['body' => null, 'deleted_at' => now(), 'deleted_by' => auth()->id(), 'deletion_reason' => 'moderated']);
            }
            $report->update(['status' => 'resolved', 'resolved_by' => auth()->id(), 'resolved_at' => now(), 'resolution' => $this->moderationReason]);
            CommunityModerationAction::query()->create(['school_id' => auth()->user()->school_id, 'conversation_id' => $report->message->conversation_id, 'message_id' => $report->message_id, 'target_user_id' => $report->message->sender_id, 'actor_id' => auth()->id(), 'action' => $resolution, 'reason' => $this->moderationReason, 'created_at' => now()]);
            app(AuditTrail::class)->record(auth()->user()->school_id, 'school_connect', 'report.resolved', 'A School Connect report was resolved.', $report, metadata: ['resolution' => $resolution], actor: auth()->user());
        });
        $this->moderationReason = '';
        session()->flash('success', 'Report resolved and audit history recorded.');
    }

    public function suspendUser(): void
    {
        $data = $this->validate(['suspendUserId' => ['required', 'integer'], 'suspendDays' => ['required', 'integer', 'min:1', 'max:365'], 'moderationReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $user = User::query()->where('school_id', auth()->user()->school_id)->findOrFail($data['suspendUserId']);
        CommunityUserSetting::query()->updateOrCreate(['school_id' => $user->school_id, 'user_id' => $user->id], ['messaging_suspended_until' => now()->addDays($data['suspendDays'])]);
        CommunityModerationAction::query()->create(['school_id' => $user->school_id, 'target_user_id' => $user->id, 'actor_id' => auth()->id(), 'action' => 'user_suspended', 'reason' => $data['moderationReason'], 'metadata' => ['days' => $data['suspendDays']], 'created_at' => now()]);
        $this->reset(['suspendUserId', 'moderationReason']);
        session()->flash('success', 'Messaging privileges suspended.');
    }

    public function render()
    {
        $schoolId = auth()->user()->school_id;
        $groups = CommunityConversation::query()->where('school_id', $schoolId)->where('type', '!=', 'private')->withCount(['activeMembers', 'messages'])->orderBy('name')->get();
        $reports = CommunityReport::query()->where('school_id', $schoolId)->with(['message.sender', 'message.conversation', 'reporter'])->latest()->limit(100)->get();
        $stats = ['members' => DB::table('community_conversation_members')->join('community_conversations', 'community_conversations.id', '=', 'community_conversation_members.conversation_id')->where('community_conversations.school_id', $schoolId)->where('community_conversation_members.status', 'active')->distinct()->count('user_id'), 'conversations' => CommunityConversation::query()->where('school_id', $schoolId)->where('status', 'active')->count(), 'groups' => $groups->count(), 'messages' => CommunityMessage::query()->whereHas('conversation', fn ($q) => $q->where('school_id', $schoolId))->count(), 'reports' => $reports->where('status', 'open')->count()];
        $users = $this->memberConversationId || $this->tab === 'settings' ? User::query()->where('school_id', $schoolId)->where('locked', false)->when($this->memberSearch, fn ($q) => $q->where('name', 'like', '%'.$this->memberSearch.'%'))->with('roles')->orderBy('name')->limit(100)->get() : collect();

        return view('livewire.school-connect.manage-school-connect', compact('groups', 'reports', 'stats', 'users'))->layout('layouts.dashboard', ['title' => 'Manage School Connect', 'description' => 'Groups, membership, moderation and policy']);
    }
}
