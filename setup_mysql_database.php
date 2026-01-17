<?php

/**
 * Setup MySQL Database for BAC Document Tracking System
 * This script creates the database and verifies MySQL connection
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "🔧 Setting up MySQL Database for BAC Document Tracking System\n";
echo "═══════════════════════════════════════════════════════\n\n";

// Get database configuration
$host = config('database.connections.mysql.host');
$port = config('database.connections.mysql.port');
$database = config('database.connections.mysql.database');
$username = config('database.connections.mysql.username');
$password = config('database.connections.mysql.password');

echo "📋 Configuration:\n";
echo "   Host: $host\n";
echo "   Port: $port\n";
echo "   Database: $database\n";
echo "   Username: $username\n";
echo "\n";

// Test connection to MySQL server (without database)
try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ MySQL server connection successful!\n\n";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '$database'");
    $exists = $stmt->rowCount() > 0;
    
    if (!$exists) {
        echo "📦 Creating database '$database'...\n";
        $pdo->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✅ Database created successfully!\n\n";
    } else {
        echo "ℹ️  Database '$database' already exists.\n\n";
    }
    
    // Test connection to the specific database
    echo "🔍 Testing connection to database '$database'...\n";
    $pdo->exec("USE `$database`");
    echo "✅ Database connection successful!\n\n";
    
    // Check current tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "📊 Current database status:\n";
    echo "   Tables: " . count($tables) . "\n";
    if (count($tables) > 0) {
        echo "   Table list: " . implode(', ', $tables) . "\n";
    }
    echo "\n";
    
    echo "═══════════════════════════════════════════════════════\n";
    echo "✅ MySQL Database Setup Complete!\n";
    echo "\n";
    echo "📋 Next Steps:\n";
    if (count($tables) === 0) {
        echo "   1. Run migrations: php artisan migrate\n";
        echo "   2. Run seeders: php artisan db:seed\n";
    } else {
        echo "   Database already has tables. To refresh:\n";
        echo "   - php artisan migrate:fresh (will drop all tables)\n";
        echo "   - php artisan db:seed (to populate data)\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n\n";
    echo "💡 Troubleshooting:\n";
    echo "   1. Ensure MySQL is running\n";
    echo "   2. Check credentials in .env file\n";
    echo "   3. Verify MySQL user has CREATE DATABASE privileges\n";
    echo "   4. Check if MySQL is accessible at $host:$port\n";
    exit(1);
}
