<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class CommunityNotification extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'user_id', 'conversation_id', 'message_id', 'type', 'title', 'body', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
