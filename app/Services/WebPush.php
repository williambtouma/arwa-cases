<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush as Pusher;
use Throwable;

/**
 * إرسال إشعارات Chrome (بتوصل حتى لو التطبيق مسكّر)
 */
class WebPush
{
    public static function isConfigured(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /**
     * @param  iterable<int>|array<int>  $userIds
     */
    public static function sendToUsers(iterable $userIds, array $payload): void
    {
        if (! self::isConfigured()) {
            return;
        }

        $ids = collect($userIds)->unique()->values();

        if ($ids->isEmpty()) {
            return;
        }

        $subscriptions = PushSubscription::query()->whereIn('user_id', $ids)->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        try {
            $pusher = new Pusher([
                'VAPID' => [
                    'subject' => config('webpush.subject'),
                    'publicKey' => config('webpush.public_key'),
                    'privateKey' => config('webpush.private_key'),
                ],
            ], ['TTL' => 6 * 3600, 'urgency' => 'high'], 10);

            $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $sub) {
                $pusher->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]), $body);
            }

            foreach ($pusher->flush() as $report) {
                // المتصفح ألغى الاشتراك: منمسحه
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::query()
                        ->where('endpoint_hash', PushSubscription::hashEndpoint($report->getEndpoint()))
                        ->delete();
                }
            }
        } catch (Throwable $e) {
            Log::warning('Web push failed', ['error' => $e->getMessage()]);
        }
    }
}
