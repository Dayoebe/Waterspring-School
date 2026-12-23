<?php

namespace App\Services\SchoolConnect;

use App\Models\CommunityConversation;
use App\Models\CommunityConversationMember;
use App\Models\CommunityUserSetting;
use App\Models\ParentRecord;
use App\Models\User;

class SchoolConnectAccess
{
    public function canAccess(User $user): bool
    {
        return $user->school_id !== null && ! $user->locked && $user->can('access school connect');
    }

    public function canView(User $user, CommunityConversation $conversation): bool
    {
        return $this->canAccess($user) && $conversation->isMember($user);
    }

    public function membership(User $user, CommunityConversation $conversation): ?CommunityConversationMember
    {
        return $conversation->members()->where('user_id', $user->id)->where('status', 'active')->first();
    }

    public function canPost(User $user, CommunityConversation $conversation): bool
    {
        $membership = $this->membership($user, $conversation);
        if (! $membership || $conversation->status !== 'active' || ! $user->can('send school connect messages')) {
            return false;
        }
        $settings = CommunityUserSetting::query()->firstOrCreate(
            ['school_id' => $user->school_id, 'user_id' => $user->id],
            ['allow_private_messages' => ! $user->hasRole('student')]
        );
        if ($settings->messaging_suspended_until?->isFuture()) {
            return false;
        }
        if ($user->hasRole('student') && ! $conversation->students_enabled) {
            return false;
        }

        return match ($conversation->posting_policy) {
            'admins' => in_array($membership->role, ['owner', 'admin'], true) || $user->can('manage school connect'),
            'staff' => $user->hasAnyRole(['teacher', 'principal', 'admin', 'super-admin', 'super_admin']),
            default => true,
        };
    }

    public function canStartPrivate(User $actor, User $recipient): bool
    {
        if ($actor->id === $recipient->id || ! $this->canAccess($actor) || (int) $actor->school_id !== (int) $recipient->school_id || $recipient->locked) {
            return false;
        }
        if ($actor->hasRole('student') || $recipient->hasRole('student')) {
            return false;
        }
        if (! $actor->hasAnyRole(['parent', 'teacher', 'principal', 'admin', 'super-admin', 'super_admin']) || ! $recipient->hasAnyRole(['parent', 'teacher', 'principal', 'admin', 'super-admin', 'super_admin'])) {
            return false;
        }
        if ($actor->hasAnyRole(['principal', 'admin', 'super-admin', 'super_admin']) || $recipient->hasAnyRole(['principal', 'admin', 'super-admin', 'super_admin'])) {
            return true;
        }

        return ! $this->isBlocked($actor, $recipient)
            && $this->recipientAllowsPrivate($recipient)
            && ($this->shareVerifiedChildClass($actor, $recipient) || $this->parentTeacherRelationship($actor, $recipient));
    }

    private function recipientAllowsPrivate(User $recipient): bool
    {
        return CommunityUserSetting::query()->where('school_id', $recipient->school_id)->where('user_id', $recipient->id)
            ->where('allow_private_messages', false)->doesntExist();
    }

    private function isBlocked(User $one, User $two): bool
    {
        return \DB::table('community_user_blocks')->where('school_id', $one->school_id)
            ->where(fn ($q) => $q->where('blocker_id', $one->id)->where('blocked_id', $two->id)
                ->orWhere(fn ($q) => $q->where('blocker_id', $two->id)->where('blocked_id', $one->id)))->exists();
    }

    private function shareVerifiedChildClass(User $one, User $two): bool
    {
        if (! $one->hasRole('parent') || ! $two->hasRole('parent')) {
            return false;
        }
        $classes = fn (User $parent) => ParentRecord::query()->active()->where('user_id', $parent->id)->whereNotNull('verified_at')
            ->join('student_records', 'student_records.user_id', '=', 'parent_records.student_id')->pluck('student_records.my_class_id');

        return $classes($one)->intersect($classes($two))->isNotEmpty();
    }

    private function parentTeacherRelationship(User $one, User $two): bool
    {
        $parent = $one->hasRole('parent') ? $one : ($two->hasRole('parent') ? $two : null);
        $teacher = $one->hasRole('teacher') ? $one : ($two->hasRole('teacher') ? $two : null);
        if (! $parent || ! $teacher) {
            return false;
        }
        $classIds = ParentRecord::query()->active()->where('user_id', $parent->id)->whereNotNull('verified_at')
            ->join('student_records', 'student_records.user_id', '=', 'parent_records.student_id')->pluck('student_records.my_class_id');

        return \DB::table('class_teacher')->where('teacher_id', $teacher->id)->whereIn('class_id', $classIds)->exists()
            || \DB::table('subject_teacher')->where('user_id', $teacher->id)->whereIn('my_class_id', $classIds)->exists();
    }
}
