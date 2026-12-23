<?php

return [
    'edit_window_minutes' => (int) env('SCHOOL_CONNECT_EDIT_WINDOW_MINUTES', 15),
    'default_retention_days' => (int) env('SCHOOL_CONNECT_RETENTION_DAYS', 365),
    'max_attachment_kilobytes' => (int) env('SCHOOL_CONNECT_MAX_ATTACHMENT_KB', 10240),
    'max_message_length' => (int) env('SCHOOL_CONNECT_MAX_MESSAGE_LENGTH', 10000),
    'messages_per_minute' => (int) env('SCHOOL_CONNECT_MESSAGES_PER_MINUTE', 30),
    'reactions' => ['👍', '❤️', '😂', '😮', '😢', '🙏'],
];
