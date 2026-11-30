<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::updateOrCreate(['code' => 'MRD'], [
            'name' => 'Mirdif Branch',
            'phone' => '042955200',
            'address' => 'مكتب 201 طابق ثاني في أفينيو باي واي اي مول - شارع الخوانيج - مردف - دبي',
            'is_active' => true,
        ]);

        Branch::updateOrCreate(['code' => 'JMR'], [
            'name' => 'Jumeirah Branch',
            'is_active' => true,
        ]);
    }
}
