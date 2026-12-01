<?php

namespace App\Services;

use App\Models\UserNotification;

class NotificationService
{
    /**
     * Gửi thông báo cho một người dùng.
     */
    public function send(int $userId, string $title, string $body, string $type = 'booking', ?array $data = null): UserNotification
    {
        return UserNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'data' => $data,
            'is_read' => false,
        ]);
    }
}

