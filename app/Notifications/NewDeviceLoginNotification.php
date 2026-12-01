<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewDeviceLoginNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $ipAddress,
        private readonly string $userAgent
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New sign-in detected',
            'message' => 'A sign-in to your account was detected from '.$this->userAgent.' ('.$this->ipAddress.').',
            'url' => route('profile.edit'),
        ];
    }
}
