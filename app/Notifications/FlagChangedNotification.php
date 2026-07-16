<?php

namespace App\Notifications;

use App\Models\Flag;
use App\Models\User;
use Illuminate\Notifications\Notification;

class FlagChangedNotification extends Notification
{
    public function __construct(
        public Flag $flag,
        public User $actor,
        public string $action,
        public ?string $changeDescription,
    ) {}

    public function via(object $notifiable): array
    {
        return [Channels\SlackWebhookChannel::class];
    }

    public function toSlackWebhook(object $notifiable): array
    {
        $blocks = [
            [
                'type' => 'header',
                'text' => [
                    'type' => 'plain_text',
                    'text' => "⚙️ Flag {$this->action}: {$this->flag->name}",
                ],
            ],
            [
                'type' => 'section',
                'fields' => [
                    [
                        'type' => 'mrkdwn',
                        'text' => "*Flag:*\n`{$this->flag->key}`",
                    ],
                    [
                        'type' => 'mrkdwn',
                        'text' => "*Changed by:*\n{$this->actor->name}",
                    ],
                ],
            ],
        ];

        if ($this->changeDescription) {
            $blocks[] = [
                'type' => 'section',
                'text' => [
                    'type' => 'mrkdwn',
                    'text' => "*Change:*\n{$this->changeDescription}",
                ],
            ];
        }

        return [
            'text' => "Flag {$this->action}: {$this->flag->key} by {$this->actor->name}",
            'blocks' => $blocks,
        ];
    }
}
