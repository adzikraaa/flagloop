<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

class SlackWebhookChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $webhookUrl = config('services.slack.webhook_url');

        if (! $webhookUrl) {
            return;
        }

        $payload = $notification->toSlackWebhook($notifiable);

        try {
            Http::timeout(5)->post($webhookUrl, $payload);
        } catch (\Exception $e) {
            report($e);
        }
    }
}
