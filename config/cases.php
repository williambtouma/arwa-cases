<?php

/**
 * إعدادات متابعة الكيسات
 * بتقدر تغيّر المدد من ملف .env بدون تعديل الكود
 */
return [

    'alerts' => [
        // حجز الموعد خلال (أيام) من استلام الكيس من المخبر
        'book_appointment_within_days' => (int) env('CASES_BOOK_APPOINTMENT_DAYS', 2),

        // تأكيد الموعد قبل (ساعات) منه
        'confirm_before_hours' => (int) env('CASES_CONFIRM_BEFORE_HOURS', 24),

        // إعادة حجز موعد بعد عدم حضور المريض خلال (أيام)
        'rebook_after_no_show_days' => (int) env('CASES_REBOOK_AFTER_NO_SHOW_DAYS', 2),

        // تسجيل نتيجة الزيارة خلال (ساعات) بعد وقت الموعد
        'visit_result_after_hours' => (int) env('CASES_VISIT_RESULT_HOURS', 12),
    ],

];
