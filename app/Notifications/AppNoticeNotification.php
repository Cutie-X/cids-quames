<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class AppNoticeNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $category,
        public ?int $referenceId = null,
        public ?string $deduplicationKey = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, url: string, category: string, reference_id: int|null, deduplication_key: string|null}
     */
    public function toDatabase(User $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'category' => $this->category,
            'reference_id' => $this->referenceId,
            'deduplication_key' => $this->deduplicationKey,
        ];
    }
}
