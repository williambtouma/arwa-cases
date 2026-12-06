<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

// عدد الإشعارات غير المقروءة (للصوت وإشعارات Chrome)
Route::middleware(['web', 'auth'])->get('/notifications/poll', function () {
    $user = auth()->user();
    $latest = $user->unreadNotifications()->latest()->first();

    return response()->json([
        'count' => $user->unreadNotifications()->count(),
        'latest_id' => $latest?->id,
        'title' => $latest?->data['title'] ?? null,
        'body' => isset($latest?->data['body']) ? strip_tags((string) $latest->data['body']) : null,
        'url' => $latest?->data['actions'][0]['url'] ?? url('/admin'),
    ]);
})->name('notifications.poll');
