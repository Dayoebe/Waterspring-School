<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityConversation extends Model
{
    use InSchool, SoftDeletes;

    protected $fillable = [
        'school_id', 'type', 'name', 'description', 'my_class_id', 'avatar_media_asset_id',
        'created_by', 'direct_key', 'posting_policy', 'students_enabled', 'status',
        'retention_days', 'last_message_at',
    ];

    protected $casts = ['students_enabled' => 'boolean', 'last_message_at' => 'datetime'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function myClass(): BelongsTo
    {
        return $this->belongsTo(MyClass::class);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'avatar_media_asset_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CommunityConversationMember::class, 'conversation_id');
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->where('status', 'active');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_conversation_members', 'conversation_id', 'user_id')->withPivot(['role', 'status', 'notification_level', 'last_read_message_id', 'joined_at', 'muted_until'])->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunityMessage::class, 'conversation_id');
    }

    public function reports(): HasMany
    {
        return $this->hasManyThrough(CommunityReport::class, CommunityMessage::class, 'conversation_id', 'message_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where('school_id', $user->school_id)
            ->whereHas('members', fn (Builder $members) => $members->where('user_id', $user->id)->where('status', 'active'));
    }

    public function isMember(User $user): bool
    {
        return (int) $this->school_id === (int) $user->school_id
            && $this->members()->where('user_id', $user->id)->where('status', 'active')->exists();
    }
}
