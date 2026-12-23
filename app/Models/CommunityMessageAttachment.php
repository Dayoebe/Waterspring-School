<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityMessageAttachment extends Model
{
    protected $fillable = ['message_id', 'media_asset_id', 'display_order'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(CommunityMessage::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }
}
