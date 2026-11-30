<?php

namespace Database\Seeders;

use App\Enums\LabType;
use App\Models\Lab;
use Illuminate\Database\Seeder;

class LabSeeder extends Seeder
{
    public function run(): void
    {
        // مخبر العيادة: واحد فقط، بيتحدّث اسمه إذا كان موجود
        Lab::updateOrCreate(['type' => LabType::Internal], [
            'name' => 'Arwa In-house Lab',
            'is_active' => true,
        ]);

        Lab::updateOrCreate(['name' => 'Canine Dental Lab'], [
            'type' => LabType::External,
            'phone' => '+971 56 888 0560',
            'phone_2' => '+971 4 881 7117',
            'email' => 'caninedentallab@gmail.com',
            'address' => 'Office #110, First Floor, Hamsa-A Building, Karama, Dubai, UAE',
            'is_active' => true,
        ]);
    }
}
