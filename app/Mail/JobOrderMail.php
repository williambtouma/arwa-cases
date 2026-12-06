<?php

namespace App\Mail;

use App\Models\JobOrder;
use App\Services\JobOrderPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * إيميل الجوب أوردر للمخبر: PDF + صور الجوب أوردر المرفقة
 */
class JobOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobOrder $jobOrder)
    {
        $this->jobOrder->loadMissing(['dentalCase.patient', 'lab', 'branch', 'doctor', 'dentalCase.doctor']);
    }

    public function envelope(): Envelope
    {
        $jo = $this->jobOrder;
        $case = $jo->dentalCase;

        $subject = collect([
            $jo->is_urgent ? 'URGENT' : null,
            $jo->type?->value !== 'new' ? strtoupper($jo->type->getLabel()) : null,
            'Job order ' . $case->case_number,
            $jo->order_number ? '#' . $jo->order_number : null,
            $case->patient?->name,
            $jo->due_date ? 'Due ' . $jo->due_date->format('d/m/Y') : null,
        ])->filter()->implode(' · ');

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.job-order', with: [
            'jo' => $this->jobOrder,
            'case' => $this->jobOrder->dentalCase,
        ]);
    }

    public function attachments(): array
    {
        $attachments = [
            Attachment::fromData(fn () => JobOrderPdf::render($this->jobOrder), JobOrderPdf::filename($this->jobOrder))
                ->withMime('application/pdf'),
        ];

        foreach ($this->jobOrder->attachments ?? [] as $path) {
            if (Storage::disk('public')->exists($path)) {
                $attachments[] = Attachment::fromStorageDisk('public', $path);
            }
        }

        return $attachments;
    }
}
