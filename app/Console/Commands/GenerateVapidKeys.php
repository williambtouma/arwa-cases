<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * بيعمل مفاتيح إشعارات Chrome. بينفّذ مرة وحدة، وبتنحط النتيجة بملف .env
 */
class GenerateVapidKeys extends Command
{
    protected $signature = 'webpush:vapid';

    protected $description = 'Generate VAPID keys for Chrome push notifications';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->info('Add these lines to your .env file:');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:noreply@arwamedicalcenter.com');
        $this->newLine();
        $this->warn('Keep the private key secret. Generate the keys once per server and do not change them, otherwise everyone must enable alerts again.');

        return self::SUCCESS;
    }
}
