<?php

namespace Database\Seeders;

use App\Models\Office;
use Illuminate\Database\Seeder;

class OfficeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $offices = [
            [
                'code' => 'BAC-SEC',
                'name' => 'BAC Secretariat',
                'acronym' => 'BAC-SEC',
                'description' => 'Bids and Awards Committee Secretariat',
                'display_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'BUD-OFF',
                'name' => 'Budget Office',
                'acronym' => 'BUD-OFF',
                'description' => 'Budget Office for procurement review',
                'display_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'LEG-OFF',
                'name' => 'Legal Office',
                'acronym' => 'LEG-OFF',
                'description' => 'Legal Office for document review',
                'display_order' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'HEAD',
                'name' => 'Head of Agency',
                'acronym' => 'HEAD',
                'description' => 'Head of Agency for final approval',
                'display_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($offices as $office) {
            Office::updateOrCreate(
                ['code' => $office['code']],
                $office
            );
        }
    }
}
