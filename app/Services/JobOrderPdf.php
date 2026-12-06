<?php

namespace App\Services;

use App\Models\JobOrder;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * ملف PDF للجوب أوردر (بيدعم العربي بأسماء المرضى)
 */
class JobOrderPdf
{
    public static function render(JobOrder $jobOrder): string
    {
        $jobOrder->loadMissing(['dentalCase.patient', 'dentalCase.doctor', 'lab', 'branch', 'doctor', 'creator', 'parent']);

        $html = view('pdf.job-order', [
            'jo' => $jobOrder,
            'case' => $jobOrder->dentalCase,
        ])->render();

        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 10,
            'margin_bottom' => 14,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetTitle('Job order ' . $jobOrder->dentalCase->case_number);
        $mpdf->SetAuthor('Arwa Dental Clinic');
        $mpdf->SetHTMLFooter('<div style="font-size:8pt; color:#94a3b8; text-align:center;">Arwa Dental Clinic · Generated ' . now()->format('d/m/Y H:i') . ' · Page {PAGENO} of {nbpg}</div>');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    public static function filename(JobOrder $jobOrder): string
    {
        $case = $jobOrder->dentalCase;
        $number = $jobOrder->order_number ? '-' . preg_replace('/[^A-Za-z0-9]/', '', $jobOrder->order_number) : '';

        return 'JobOrder-' . $case->case_number . $number . '.pdf';
    }
}
