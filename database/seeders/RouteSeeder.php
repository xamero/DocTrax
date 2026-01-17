<?php

namespace Database\Seeders;

use App\Models\Office;
use App\Models\Route;
use App\Models\RouteOffice;
use Illuminate\Database\Seeder;

class RouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Standard Procurement Route
        $standardRoute = Route::updateOrCreate(
            ['code' => 'STD-PROC-001'],
            [
                'name' => 'Standard Procurement Route',
                'description' => 'Standard route for competitive bidding procurement',
                'procurement_type' => 'competitive_bidding',
                'min_amount' => 500000.00,
                'max_amount' => null,
                'is_active' => true,
                'version' => 1,
            ]
        );

        // Add offices to standard route
        $budgetOffice = Office::where('code', 'BUD-OFF')->first();
        $bacSec = Office::where('code', 'BAC-SEC')->first();
        $head = Office::where('code', 'HEAD')->first();

        if ($budgetOffice && $bacSec && $head) {
            // Sequence 1: Budget Office
            RouteOffice::updateOrCreate(
                [
                    'route_id' => $standardRoute->id,
                    'office_id' => $budgetOffice->id,
                ],
                [
                    'sequence' => 1,
                    'is_required' => true,
                    'is_conditional' => false,
                    'estimated_days' => 3,
                    'is_active' => true,
                ]
            );

            // Sequence 2: BAC Secretariat
            RouteOffice::updateOrCreate(
                [
                    'route_id' => $standardRoute->id,
                    'office_id' => $bacSec->id,
                ],
                [
                    'sequence' => 2,
                    'is_required' => true,
                    'is_conditional' => false,
                    'estimated_days' => 5,
                    'is_active' => true,
                ]
            );

            // Sequence 3: Head of Agency
            RouteOffice::updateOrCreate(
                [
                    'route_id' => $standardRoute->id,
                    'office_id' => $head->id,
                ],
                [
                    'sequence' => 3,
                    'is_required' => true,
                    'is_conditional' => false,
                    'estimated_days' => 2,
                    'is_active' => true,
                ]
            );
        }

        // Small Value Procurement Route
        $smallValueRoute = Route::updateOrCreate(
            ['code' => 'SV-PROC-001'],
            [
                'name' => 'Small Value Procurement Route',
                'description' => 'Route for small value procurement (below 500K)',
                'procurement_type' => 'small_value',
                'min_amount' => 50000.00,
                'max_amount' => 500000.00,
                'is_active' => true,
                'version' => 1,
            ]
        );

        if ($bacSec && $head) {
            // Sequence 1: BAC Secretariat
            RouteOffice::updateOrCreate(
                [
                    'route_id' => $smallValueRoute->id,
                    'office_id' => $bacSec->id,
                ],
                [
                    'sequence' => 1,
                    'is_required' => true,
                    'is_conditional' => false,
                    'estimated_days' => 3,
                    'is_active' => true,
                ]
            );

            // Sequence 2: Head of Agency
            RouteOffice::updateOrCreate(
                [
                    'route_id' => $smallValueRoute->id,
                    'office_id' => $head->id,
                ],
                [
                    'sequence' => 2,
                    'is_required' => true,
                    'is_conditional' => false,
                    'estimated_days' => 2,
                    'is_active' => true,
                ]
            );
        }
    }
}
