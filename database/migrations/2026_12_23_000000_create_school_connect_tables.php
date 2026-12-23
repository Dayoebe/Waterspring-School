<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('my_class_id')->nullable()->constrained('my_classes')->nullOnDelete();
            $table->foreignId('avatar_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('direct_key')->nullable();
            $table->string('posting_policy', 24)->default('members');
            $table->boolean('students_enabled')->default(false);
            $table->string('status', 24)->default('active');
            $table->unsignedSmallInteger('retention_days')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'direct_key'], 'community_conversations_direct_unique');
            $table->index(['school_id', 'type', 'status'], 'community_conversations_school_type_status');
            $table->index(['school_id', 'last_message_at'], 'community_conversations_recent');
        });

        Schema::create('community_conversation_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('community_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24)->default('member');
            $table->string('status', 24)->default('active');
            $table->string('notification_level', 24)->default('all');
            $table->foreignId('last_read_message_id')->nullable();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('muted_until')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id'], 'community_members_unique');
            $table->index(['user_id', 'status', 'conversation_id'], 'community_members_user_status');
        });

        Schema::create('community_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('community_conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reply_to_id')->nullable()->constrained('community_messages')->nullOnDelete();
            $table->text('body')->nullable();
            $table->string('kind', 24)->default('message');
            $table->json('metadata')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deletion_reason')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id'], 'community_messages_conversation_page');
            $table->index(['sender_id', 'created_at'], 'community_messages_sender_date');
        });

        Schema::table('community_conversation_members', function (Blueprint $table) {
            $table->foreign('last_read_message_id', 'community_members_last_read_foreign')
                ->references('id')->on('community_messages')->nullOnDelete();
        });

        Schema::create('community_message_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('community_messages')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained('media_assets')->restrictOnDelete();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['message_id', 'media_asset_id'], 'community_attachments_unique');
        });

        Schema::create('community_message_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('community_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 24);
            $table->timestamps();
            $table->unique(['message_id', 'user_id', 'reaction'], 'community_reactions_unique');
        });

        Schema::create('community_message_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('community_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['message_id', 'user_id'], 'community_reads_unique');
            $table->index(['user_id', 'read_at'], 'community_reads_user_date');
        });

        Schema::create('community_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->constrained('community_messages')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 80);
            $table->text('details')->nullable();
            $table->string('status', 24)->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();
            $table->unique(['message_id', 'reported_by'], 'community_reports_reporter_unique');
            $table->index(['school_id', 'status', 'created_at'], 'community_reports_school_status');
        });

        Schema::create('community_moderation_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('community_conversations')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('community_messages')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->text('reason');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'created_at'], 'community_moderation_school_date');
        });

        Schema::create('community_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('community_conversations')->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('community_messages')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at', 'created_at'], 'community_notifications_user_unread');
        });

        Schema::create('community_user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('notify_private_messages')->default(true);
            $table->boolean('notify_group_messages')->default(true);
            $table->boolean('notify_mentions')->default(true);
            $table->boolean('notify_announcements')->default(true);
            $table->boolean('push_enabled')->default(true);
            $table->boolean('allow_private_messages')->default(true);
            $table->timestamp('messaging_suspended_until')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'user_id'], 'community_settings_school_user_unique');
        });

        Schema::create('community_user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'blocker_id', 'blocked_id'], 'community_blocks_unique');
        });

        $permissions = collect([
            'access school connect', 'send school connect messages', 'create school connect conversations',
            'create school connect announcements', 'manage school connect', 'moderate school connect',
        ])->mapWithKeys(fn (string $name) => [$name => Permission::findOrCreate($name, 'web')]);

        foreach (['principal', 'admin'] as $roleName) {
            Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($permissions->values());
        }
        foreach (['teacher', 'parent'] as $roleName) {
            Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo([
                $permissions['access school connect'], $permissions['send school connect messages'], $permissions['create school connect conversations'],
            ]);
        }
        Role::query()->where('name', 'student')->where('guard_name', 'web')->first()?->givePermissionTo([
            $permissions['access school connect'], $permissions['send school connect messages'],
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('community_user_blocks');
        Schema::dropIfExists('community_user_settings');
        Schema::dropIfExists('community_notifications');
        Schema::dropIfExists('community_moderation_actions');
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('community_message_reads');
        Schema::dropIfExists('community_message_reactions');
        Schema::dropIfExists('community_message_attachments');
        Schema::table('community_conversation_members', fn (Blueprint $table) => $table->dropForeign('community_members_last_read_foreign'));
        Schema::dropIfExists('community_messages');
        Schema::dropIfExists('community_conversation_members');
        Schema::dropIfExists('community_conversations');
        Permission::query()->whereIn('name', [
            'access school connect', 'send school connect messages', 'create school connect conversations',
            'create school connect announcements', 'manage school connect', 'moderate school connect',
        ])->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
