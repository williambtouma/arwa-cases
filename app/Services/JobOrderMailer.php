<?php

namespace App\Services;

use App\Mail\JobOrderMail;
use App\Models\JobOrder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * إرسال الجوب أوردر للمخبر بالإيميل، وتسجيل النتيجة برحلة الكيس.
 * أي خطأ بالإيميل ما بيوقف الشغل، بس بينسجّل.
 */
class JobOrderMailer
{
    public static function send(JobOrder $jobOrder, bool $automatic = true): bool
    {
        $jobOrder->loadMissing(['lab', 'dentalCase']);
        $case = $jobOrder->dentalCase;
        $email = trim((string) $jobOrder->lab?->email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $case->logEvent('job_order.email_skipped', 'Not emailed: lab "' . $jobOrder->lab?->name . '" has no valid email.', $jobOrder);

            return false;
        }

        try {
            Mail::to($email)->send(new JobOrderMail($jobOrder));
        } catch (Throwable $e) {
            Log::error('Job order email failed', ['job_order' => $jobOrder->id, 'error' => $e->getMessage()]);
            $case->logEvent('job_order.email_failed', 'Email to ' . $email . ' failed: ' . str($e->getMessage())->limit(180), $jobOrder);

            return false;
        }

        $jobOrder->forceFill(['emailed_at' => now(), 'emailed_to' => $email])->saveQuietly();
        $case->logEvent('job_order.emailed', ($automatic ? 'Automatically emailed' : 'Emailed') . ' to ' . $email . ' with PDF.', $jobOrder);

        return true;
    }
}
