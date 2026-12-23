<?php

namespace App\Services\SchoolConnect;

use App\Models\CommunityConversation;
use App\Models\MyClass;
use App\Models\ParentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SchoolConnectProvisioner
{
    public function provisionSchool(int $schoolId, User $actor): array
    {
        return DB::transaction(function () use ($schoolId, $actor): array {
            $general = CommunityConversation::query()->firstOrCreate(
                ['school_id' => $schoolId, 'type' => 'group', 'name' => 'General Parents Community'],
                ['description' => 'The verified parents and guardians community.', 'created_by' => $actor->id, 'posting_policy' => 'members', 'status' => 'active']
            );
            $announcements = CommunityConversation::query()->firstOrCreate(
                ['school_id' => $schoolId, 'type' => 'announcement', 'name' => 'School Announcements'],
                ['description' => 'Official school-wide announcements.', 'created_by' => $actor->id, 'posting_policy' => 'admins', 'status' => 'active']
            );
            $parents = User::query()->where('school_id', $schoolId)->role('parent')->where('locked', false)
                ->whereHas('guardianLinks', fn ($q) => $q->active()->whereNotNull('verified_at'))->pluck('id');
            $staff = User::query()->where('school_id', $schoolId)->where('locked', false)->role(['principal', 'admin'])->pluck('id');
            $this->syncMembers($general, $parents, $staff);
            $this->syncMembers($announcements, $parents->merge($staff), $staff);

            $classes = MyClass::query()->whereHas('classGroup', fn ($q) => $q->where('school_id', $schoolId))->instructional()->get();
            foreach ($classes as $class) {
                $conversation = CommunityConversation::query()->firstOrCreate(
                    ['school_id' => $schoolId, 'type' => 'group', 'my_class_id' => $class->id],
                    ['name' => $class->name.' Parents', 'description' => 'Verified parents and assigned teachers for '.$class->name.'.', 'created_by' => $actor->id, 'posting_policy' => 'members', 'status' => 'active']
                );
                $classParents = ParentRecord::query()->active()->whereNotNull('verified_at')
                    ->join('student_records', 'student_records.user_id', '=', 'parent_records.student_id')
                    ->join('users', 'users.id', '=', 'parent_records.user_id')
                    ->where('student_records.my_class_id', $class->id)->where('users.school_id', $schoolId)->where('users.locked', false)
                    ->pluck('parent_records.user_id');
                $teachers = DB::table('class_teacher')->where('class_id', $class->id)->pluck('teacher_id')
                    ->merge(DB::table('subject_teacher')->where('my_class_id', $class->id)->pluck('user_id'))->unique();
                $this->syncMembers($conversation, $classParents->merge($teachers)->merge($staff), $teachers->merge($staff));
            }

            return ['groups' => $classes->count() + 2, 'members' => $parents->count()];
        });
    }

    private function syncMembers(CommunityConversation $conversation, $members, $admins): void
    {
        $adminIds = $admins->map(fn ($id) => (int) $id)->all();
        $rows = collect($members)->unique()->map(fn ($id) => [
            'conversation_id' => $conversation->id, 'user_id' => $id,
            'role' => in_array((int) $id, $adminIds, true) ? 'admin' : 'member',
            'status' => 'active', 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ])->all();
        if ($rows) {
            DB::table('community_conversation_members')->upsert($rows, ['conversation_id', 'user_id'], ['role', 'status', 'updated_at']);
        }
    }
}
