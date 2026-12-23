# School Connect

School Connect is WaterSpring's authenticated, school-scoped community messaging platform. It uses the existing `User`, guardian, class, teacher, role/permission, audit, managed-media, PWA, dashboard and Livewire infrastructure.

## User experience

- `/dashboard/school-connect` provides responsive private, group and announcement conversations, conversation/message search, unread filters, replies, emoji reactions, editing, deletion, read state, typing state, secure attachments, reports and notification/privacy preferences.
- `/dashboard/school-connect/manage` provides real database statistics, group and announcement management, membership and group-admin controls, class-group provisioning, archive/restore, report resolution and messaging suspension.
- Automatic provisioning creates the General Parents Community, School Announcements and class-parent groups. It only includes active verified guardian links and assigned class/subject teachers. Re-running it is idempotent.
- Student accounts cannot start private conversations. A student can post only when the account has the School Connect permissions and the specific group has `students_enabled` enabled.

## Database

The migration `2026_12_23_000000_create_school_connect_tables.php` creates:

- `community_conversations`: private, group and announcement identity, class scope, posting and retention policy.
- `community_conversation_members`: the authoritative membership and authorization boundary, role, mute preference and last-read pointer.
- `community_messages`: sender, body, reply, edit and deletion metadata.
- `community_message_attachments`: protected managed-media references.
- `community_message_reactions` and `community_message_reads`.
- `community_reports` and immutable-style `community_moderation_actions`.
- `community_notifications`: in-app notification records.
- `community_user_settings`: notification, privacy and messaging-suspension settings.
- `community_user_blocks`: private-conversation safety boundary.

Unique membership, reaction, read, report and direct-conversation constraints prevent duplicates. School, conversation, recent-message, unread and moderation indexes support common queries.

Run the migration during a controlled deployment:

```bash
php artisan migrate --force
php artisan permissions:sync-matrix
```

The management page's **Synchronise school groups** action should then be run once per school. It is safe to run again after class, guardian or teacher assignments change.

## Reverb and Echo

`laravel/reverb`, `laravel-echo` and `pusher-js` are installed. The frontend subscribes only to server-authorized private conversation channels. The required variables are listed in `.env.example`:

```dotenv
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=unique-app-id
REVERB_APP_KEY=long-random-key
REVERB_APP_SECRET=long-random-secret
REVERB_HOST=connect.example.edu
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

After changing `VITE_*` variables, run `npm run build`. In production, run Reverb under systemd/Supervisor and proxy the public WSS hostname to its internal port:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Use unique secrets, TLS/WSS, a restrictive firewall and the same authenticated application origin. Restart Reverb after deployments with `php artisan reverb:restart`.

## Workers and schedules

The existing queue worker remains required for the rest of WaterSpring's queued notifications and delivery jobs:

```bash
php artisan queue:work --queue=default --tries=3 --timeout=120
php artisan schedule:work
```

The scheduler runs `school-connect:prune` daily at 01:55. The command permanently removes messages and protected attachment files after each conversation's retention period. Preview the impact with:

```bash
php artisan school-connect:prune --dry-run
```

## Private media and security

- Attachments are MIME-verified by `ManagedMediaService`, stored on the non-public local disk and exposed through the existing authenticated media controller.
- `MediaAccessService` grants a School Connect attachment only to an active member of its conversation, its uploader or an authorized moderator.
- UI checks are informational. Posting, viewing, private-chat eligibility, group administration, reporting, moderation and broadcast subscription are re-authorized on the server.
- Private parent contacts are limited to verified relationships: parents sharing a child's class, parent/assigned-teacher pairs, or school leadership. Students are excluded.
- Messages are escaped by Blade, uploads are allow-listed and size-limited, and send/typing rate limits apply per authenticated user.
- Moderation and reports create audit records; message removals retain attribution and reason metadata.
- Empty groups can be deleted; groups containing history must be archived, preserving school records.

## PWA notifications

School Connect writes in-app notifications and exposes a user preference for PWA push. The existing WaterSpring service worker currently provides offline/install behavior but has no push-subscription registry or VAPID delivery provider. Therefore browser push delivery remains infrastructure-gated: add a consented push-subscription table/provider, VAPID keys, a queued delivery job and `push`/`notificationclick` service-worker handlers before enabling production push. In-app notifications and real-time Reverb delivery do not depend on that future integration.

