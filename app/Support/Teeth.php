<?php

namespace App\Support;

/**
 * ترقيم الأسنان الدولي FDI بنفس ترتيب ورقة الجوب أوردر
 */
class Teeth
{
    /** الصف العلوي: 18 → 11 | 21 → 28 */
    public const UPPER = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];

    /** الصف السفلي: 48 → 41 | 31 → 38 */
    public const LOWER = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];

    /** خيارات للفورم بنفس ترتيب الرسمة (صفين × 16) */
    public static function options(): array
    {
        $options = [];

        foreach ([...self::UPPER, ...self::LOWER] as $tooth) {
            $options[(string) $tooth] = (string) $tooth;
        }

        return $options;
    }

    /** نص مختصر للعرض: #11, #13 */
    public static function format(?array $teeth): string
    {
        if (blank($teeth)) {
            return '-';
        }

        return collect($teeth)->map(fn ($t) => '#' . $t)->implode(', ');
    }
}
