<?php

use App\Filament\Resources\DentalCases\DentalCaseResource;
use App\Models\JobOrder;
use App\Models\PushSubscription;
use App\Services\DatabaseBackup;
use App\Services\JobOrderPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['web', 'auth'])->group(function () {

    // عدد الإشعارات غير المقروءة (للصوت داخل التطبيق)
    Route::get('/notifications/poll', function () {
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

    // تسجيل متصفح الموظف لإشعارات Chrome
    Route::post('/push/subscribe', function (Request $request) {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:20'],
        ]);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])],
            [
                'user_id' => auth()->id(),
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => str((string) $request->userAgent())->limit(250)->toString(),
            ],
        );

        return response()->json(['ok' => true]);
    })->name('push.subscribe');

    Route::post('/push/unsubscribe', function (Request $request) {
        $endpoint = (string) $request->input('endpoint');

        PushSubscription::query()
            ->where('user_id', auth()->id())
            ->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))
            ->delete();

        return response()->json(['ok' => true]);
    })->name('push.unsubscribe');

    // تنزيل نسخة احتياطية (للأدمن فقط)
    Route::get('/backups/{name}/download', function (string $name) {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $path = DatabaseBackup::path($name);
        abort_unless($path !== null, 404);

        return response()->download($path, basename($path), ['Content-Type' => 'application/gzip']);
    })->where('name', '[A-Za-z0-9_.\-]+')->name('backups.download');

    // PDF الجوب أوردر (بس للي بيحق له يشوف الكيس)
    Route::get('/job-orders/{jobOrder}/pdf', function (JobOrder $jobOrder) {
        $user = auth()->user();

        $canView = DentalCaseResource::getEloquentQuery()->whereKey($jobOrder->dental_case_id)->exists()
            && (! $user->isLab() || $jobOrder->lab_id === $user->lab_id);

        abort_unless($canView, 403);

        return response(JobOrderPdf::render($jobOrder), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . JobOrderPdf::filename($jobOrder) . '"',
        ]);
    })->name('job-orders.pdf');
});
