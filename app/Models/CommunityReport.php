<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityReport extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'message_id', 'reported_by', 'reason', 'details', 'status', 'resolved_by', 'resolved_at', 'resolution'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(CommunityMessage::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
