<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Office;
use App\Models\Route;
use App\Models\Document;
use App\Models\Notification;
use App\Services\NotificationService;

echo "Creating test notifications...\n\n";

// Get or create user
$user = User::where('email', 'admin@example.com')->first();
if (!$user) {
    $user = User::create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
        'role' => 'super_admin',
        'is_active' => true,
    ]);
    echo "Created user: {$user->email}\n";
} else {
    echo "Using existing user: {$user->email}\n";
}

// Get office
$office = Office::first();
if ($office && $user->office_id !== $office->id) {
    $user->update(['office_id' => $office->id]);
    echo "Assigned user to office: {$office->name}\n";
}

// Get or create route
$route = Route::first();
if (!$route) {
    $route = Route::create([
        'code' => 'TEST-ROUTE',
        'name' => 'Test Route',
        'description' => 'Test route for notifications',
        'is_active' => true,
    ]);
    echo "Created test route\n";
}

// Create a test document
$document = Document::create([
    'tracking_number' => 'BAC-2026-TEST-' . time(),
    'title' => 'Test Document for Notifications',
    'description' => 'This is a test document to demonstrate notifications',
    'procurement_type' => 'competitive_bidding',
    'amount' => 100000,
    'route_id' => $route->id,
    'origin_office_id' => $office ? $office->id : 1,
    'current_office_id' => $office ? $office->id : 1,
    'status' => 'registered',
    'registered_by' => $user->id,
    'registered_at' => now(),
]);

echo "Created document: {$document->tracking_number}\n\n";

// Create notifications
$notificationService = app(NotificationService::class);

// Simulate document received
if ($office) {
    $notificationService->notifyDocumentReceived($document, $office, $user);
    echo "✓ Created 'Document Received' notification\n";
}

// Create a forward notification
$nextOffice = Office::where('id', '!=', $office ? $office->id : 0)->first();
if ($nextOffice) {
    $notificationService->notifyDocumentForwarded($document, $office, $nextOffice, $user);
    echo "✓ Created 'Document Forwarded' notification\n";
}

// Create an action taken notification
if ($office) {
    $notificationService->notifyDocumentActionTaken($document, 'approved', $user);
    echo "✓ Created 'Document Action Taken' notification\n";
}

$unreadCount = Notification::where('user_id', $user->id)->where('is_read', false)->count();

echo "\n" . str_repeat("=", 60) . "\n";
echo "SUMMARY\n";
echo str_repeat("=", 60) . "\n";
echo "User: {$user->email}\n";
echo "Total Notifications: " . Notification::where('user_id', $user->id)->count() . "\n";
echo "Unread Notifications: {$unreadCount}\n";
echo "\n";

// Show recent notifications
$notifications = Notification::where('user_id', $user->id)
    ->orderBy('created_at', 'desc')
    ->limit(5)
    ->get();

echo "Recent Notifications:\n";
echo str_repeat("-", 60) . "\n";
foreach ($notifications as $notif) {
    $readStatus = $notif->is_read ? '✓ Read' : '✗ Unread';
    echo "[{$readStatus}] {$notif->title}\n";
    echo "   {$notif->message}\n";
    echo "   Created: {$notif->created_at}\n\n";
}

echo "\n✅ Test notifications created!\n";
echo "📧 Login credentials: admin@example.com / password\n";
echo "🔔 Check the notification bell in the header after logging in!\n";
