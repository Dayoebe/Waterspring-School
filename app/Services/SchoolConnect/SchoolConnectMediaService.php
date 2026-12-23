<?php

namespace App\Services\SchoolConnect;

use App\Models\CommunityMessage;
use App\Models\CommunityMessageAttachment;
use App\Models\User;
use App\Services\ManagedMediaService;
use App\Support\ContentVisibility;
use Illuminate\Http\UploadedFile;

class SchoolConnectMediaService
{
    public function attach(CommunityMessage $message, UploadedFile $upload, User $uploader, int $order = 0): CommunityMessageAttachment
    {
        $asset = app(ManagedMediaService::class)->storePrivate($upload, $uploader, 'school_connect', ContentVisibility::PRIVATE, maxBytes: config('school-connect.max_attachment_kilobytes') * 1024);

        return $message->attachments()->create(['media_asset_id' => $asset->id, 'display_order' => $order]);
    }
}
