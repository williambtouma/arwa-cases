<?php

namespace App\Support;

use App\Models\User;
use App\Services\WebPush;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * إشعار واحد بيوصل بطريقتين: جرس التطبيق + إشعار Chrome (Web Push)
 */
class Notifier
{
    /**
     * @param  Collection<int, User>|iterable<User>  $users
     * @param  string  $status  info | success | warning | danger
     */
    public static function send(iterable $users, string $title, string $body, string $url, string $status = 'info', bool $urgent = false): void
    {
        $users = collect($users)
            ->filter(fn ($u) => $u instanceof User && $u->is_active)
            ->unique('id')
            ->values();

        // ما منبعت إشعار للشخص اللي عمل الخطوة نفسه
        if ($current = auth()->id()) {
            $users = $users->reject(fn (User $u) => $u->id === $current)->values();
        }

        if ($users->isEmpty()) {
            return;
        }

        try {
            $notification = Notification::make()
                ->title($title)
                ->body($body)
                ->actions([
                    Action::make('open')->label('Open case')->url($url)->markAsRead(),
                ]);

            match ($status) {
                'success' => $notification->success(),
                'warning' => $notification->warning(),
                'danger' => $notification->danger(),
                default => $notification->info(),
            };

            $notification->sendToDatabase($users);
        } catch (Throwable $e) {
            Log::warning('Database notification failed', ['error' => $e->getMessage()]);
        }

        WebPush::sendToUsers($users->pluck('id'), [
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'urgent' => $urgent,
            'tag' => md5($title . $body),
        ]);
    }
}
