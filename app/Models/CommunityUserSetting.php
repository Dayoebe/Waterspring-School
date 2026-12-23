<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class CommunityUserSetting extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'user_id', 'notify_private_messages', 'notify_group_messages', 'notify_mentions', 'notify_announcements', 'push_enabled', 'allow_private_messages', 'messaging_suspended_until'];

    protected $casts = ['notify_private_messages' => 'boolean', 'notify_group_messages' => 'boolean', 'notify_mentions' => 'boolean', 'notify_announcements' => 'boolean', 'push_enabled' => 'boolean', 'allow_private_messages' => 'boolean', 'messaging_suspended_until' => 'datetime'];
}
