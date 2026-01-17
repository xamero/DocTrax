<?php

/**
 * Test API endpoints
 * This script tests the API endpoints to verify they're working
 */

$baseUrl = 'http://127.0.0.1:8000/api';

echo "🧪 Testing BAC Document Tracking System API\n";
echo "═══════════════════════════════════════════════════════\n\n";

// Test 1: Public Tracking
echo "1️⃣ Testing Public Tracking API...\n";
$ch = curl_init($baseUrl . '/public/track/BAC-2026-000001');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);
    if ($data['success']) {
        echo "   ✅ Public tracking works!\n";
        echo "      Document: {$data['data']['title']}\n";
        echo "      Status: {$data['data']['status']}\n";
        echo "      Current Office: " . ($data['data']['current_office']['name'] ?? 'N/A') . "\n";
    } else {
        echo "   ❌ API returned error: {$data['error']['message']}\n";
    }
} else {
    echo "   ❌ HTTP Error: $httpCode\n";
}

echo "\n";

// Test 2: Health Check
echo "2️⃣ Testing Application Health...\n";
$ch = curl_init('http://127.0.0.1:8000/up');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    echo "   ✅ Application is healthy!\n";
} else {
    echo "   ❌ Health check failed: HTTP $httpCode\n";
}

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "✅ API Testing Complete\n";
echo "\n";
echo "📋 Next Steps:\n";
echo "   1. Open browser to: http://127.0.0.1:8000\n";
echo "   2. Login with: admin@example.com / password\n";
echo "   3. Navigate to: http://127.0.0.1:8000/documents\n";
echo "   4. Test public tracking: http://127.0.0.1:8000/track/BAC-2026-000001\n";
