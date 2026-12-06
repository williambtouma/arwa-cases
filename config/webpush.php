<?php

/**
 * إشعارات Chrome (Web Push)
 * المفاتيح بتنعمل مرة وحدة بأمر: php artisan webpush:vapid
 */
return [
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
    'subject' => env('VAPID_SUBJECT', 'mailto:noreply@arwamedicalcenter.com'),
];
