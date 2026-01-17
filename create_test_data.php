<?php

/**
 * Quick test data creation script
 * Run: php create_test_data.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Office;
use App\Models\Route;
use App\Models\Document;
use Illuminate\Support\Facades\Hash;

echo "Creating test data...\n\n";

// Get offices
$bacSec = Office::where('code', 'BAC-SEC')->first();
$budOff = Office::where('code', 'BUD-OFF')->first();
$head = Office::where('code', 'HEAD')->first();

if (!$bacSec || !$budOff || !$head) {
    echo "ERROR: Offices not found. Please run seeders first: php artisan db:seed\n";
    exit(1);
}

// Create Super Admin
$admin = User::updateOrCreate(
    ['email' => 'admin@example.com'],
    [
        'name' => 'Super Administrator',
        'password' => Hash::make('password'),
        'role' => 'super_admin',
        'office_id' => null,
        'is_active' => true,
    ]
);
echo "✅ Super Admin created: admin@example.com / password\n";

// Create Office Users
$bacUser = User::updateOrCreate(
    ['email' => 'bac@example.com'],
    [
        'name' => 'BAC Secretariat User',
        'password' => Hash::make('password'),
        'role' => 'office_user',
        'office_id' => $bacSec->id,
        'is_active' => true,
    ]
);
echo "✅ BAC User created: bac@example.com / password\n";

$budUser = User::updateOrCreate(
    ['email' => 'budget@example.com'],
    [
        'name' => 'Budget Office User',
        'password' => Hash::make('password'),
        'role' => 'office_user',
        'office_id' => $budOff->id,
        'is_active' => true,
    ]
);
echo "✅ Budget User created: budget@example.com / password\n";

// Get standard route
$route = Route::where('code', 'STD-PROC-001')->first();
if (!$route) {
    echo "ERROR: Route not found. Please run seeders first: php artisan db:seed\n";
    exit(1);
}

// Create test document
$document = Document::create([
    'tracking_number' => 'BAC-' . date('Y') . '-000001',
    'title' => 'Test Procurement Document',
    'description' => 'This is a test document created for system testing',
    'procurement_type' => 'competitive_bidding',
    'amount' => 500000.00,
    'route_id' => $route->id,
    'origin_office_id' => $bacSec->id,
    'current_office_id' => $budOff->id, // Start at Budget Office
    'status' => 'in_transit',
    'registered_by' => $admin->id,
    'registered_at' => now(),
]);

echo "✅ Test Document created: {$document->tracking_number}\n";

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "📋 TEST DATA SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";
echo "\n";
echo "🔐 LOGIN CREDENTIALS:\n";
echo "   Super Admin: admin@example.com / password\n";
echo "   BAC User:    bac@example.com / password\n";
echo "   Budget User: budget@example.com / password\n";
echo "\n";
echo "📄 TEST DOCUMENT:\n";
echo "   Tracking Number: {$document->tracking_number}\n";
echo "   Title: {$document->title}\n";
echo "   Current Office: {$budOff->name}\n";
echo "   Status: {$document->status}\n";
echo "\n";
echo "🌐 TEST URLS:\n";
echo "   Home:        http://127.0.0.1:8000\n";
echo "   Login:       http://127.0.0.1:8000/login\n";
echo "   Documents:   http://127.0.0.1:8000/documents\n";
echo "   Register:    http://127.0.0.1:8000/documents/create\n";
echo "   Public Track: http://127.0.0.1:8000/track/{$document->tracking_number}\n";
echo "\n";
echo "✅ Test data created successfully!\n";
echo "   Open your browser and start testing!\n";
