<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class CommunityModerationAction extends Model
{
    use InSchool;

    public $timestamps = false;

    protected $fillable = ['school_id', 'conversation_id', 'message_id', 'target_user_id', 'actor_id', 'action', 'reason', 'metadata', 'created_at'];

    protected $casts = ['metadata' => 'array', 'created_at' => 'datetime'];
}
