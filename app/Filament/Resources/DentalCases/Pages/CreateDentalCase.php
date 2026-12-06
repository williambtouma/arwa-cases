<?php

namespace App\Filament\Resources\DentalCases\Pages;

use App\Enums\CaseStatus;
use App\Enums\JobOrderStatus;
use App\Enums\JobOrderType;
use App\Filament\Resources\DentalCases\DentalCaseResource;
use App\Models\DentalCase;
use App\Services\JobOrderMailer;
use App\Support\CaseNotifications;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateDentalCase extends CreateRecord
{
    protected static string $resource = DentalCaseResource::class;

    protected static ?string $title = 'Open new case';

    protected function handleRecordCreation(array $data): Model
    {
        $jobOrderData = $data['job_order'] ?? [];
        unset($data['job_order']);

        $case = DB::transaction(function () use ($data, $jobOrderData) {
            /** @var DentalCase $case */
            $case = DentalCase::create([
                ...$data,
                'status' => CaseStatus::AwaitingLab,
            ]);

            $jobOrder = $case->jobOrders()->create([
                ...$jobOrderData,
                'type' => JobOrderType::New,
                'status' => JobOrderStatus::Sent,
                'branch_id' => $case->branch_id,
                'doctor_id' => $case->doctor_id,
            ]);

            // أول سطر برحلة الكيس
            $case->stageLogs()->create([
                'job_order_id' => $jobOrder->id,
                'from_status' => null,
                'to_status' => CaseStatus::AwaitingLab->value,
                'event' => 'case.opened',
                'note' => 'Case opened with job order' . ($jobOrder->order_number ? " #{$jobOrder->order_number}" : '')
                    . ' to ' . $jobOrder->lab->name,
                'branch_id' => $case->branch_id,
                'user_id' => auth()->id(),
            ]);

            return $case;
        });

        // إرسال الجوب أوردر للمخبر بالإيميل (PDF) + إشعار لحسابات المخبر
        if ($jobOrder = $case->jobOrders()->latest('id')->first()) {
            JobOrderMailer::send($jobOrder);
            CaseNotifications::jobOrderCreated($jobOrder);
        }

        return $case;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Case ' . $this->getRecord()->case_number . ' opened';
    }
}
