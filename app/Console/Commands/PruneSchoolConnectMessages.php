<?php

namespace App\Console\Commands;

use App\Models\CommunityConversation;
use App\Models\CommunityMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PruneSchoolConnectMessages extends Command
{
    protected $signature = 'school-connect:prune {--dry-run : Count expired messages without removing them}';

    protected $description = 'Apply each School Connect conversation retention policy.';

    public function handle(): int
    {
        $total = 0;
        CommunityConversation::query()->withoutGlobalScopes()->whereNotNull('retention_days')->each(function (CommunityConversation $conversation) use (&$total): void {
            $query = CommunityMessage::query()->where('conversation_id', $conversation->id)->where('created_at', '<', now()->subDays($conversation->retention_days));
            $count = $query->count();
            $total += $count;
            if ($this->option('dry-run') || $count === 0) {
                return;
            }
            $query->with('attachments.mediaAsset')->chunkById(100, function ($messages): void {
                foreach ($messages as $message) {
                    DB::transaction(function () use ($message): void {
                        foreach ($message->attachments as $attachment) {
                            $asset = $attachment->mediaAsset;
                            if ($asset && $asset->usage_area === 'school_connect') {
                                Storage::disk($asset->disk)->delete(array_filter([$asset->path, $asset->optimized_path]));
                                $asset->delete();
                            }
                        }
                        $message->delete();
                    });
                }
            });
        });
        $this->info(($this->option('dry-run') ? 'Would prune ' : 'Pruned ').$total.' School Connect messages.');

        return self::SUCCESS;
    }
}
