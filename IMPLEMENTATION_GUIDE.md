# BAC Document Tracking System - Implementation Guide

## Quick Start

This guide provides step-by-step instructions for implementing the BAC Document Tracking System.

## Prerequisites

Before starting, ensure you have:

- PHP 8.2+ installed
- Composer installed
- Node.js 20+ installed
- MySQL 8.0+ or PostgreSQL 13+ installed
- Redis installed (for queues and caching)

## Installation Steps

### 1. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 2. Environment Configuration

Copy the `.env.example` file to `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your configuration:

```env
APP_NAME="BAC Document Tracking System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bac_tracking
DB_USERNAME=your_username
DB_PASSWORD=your_password

QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis

FILESYSTEM_DISK=local
# For production: FILESYSTEM_DISK=s3
```

### 3. Install Required Packages

Install packages for QR codes, barcodes, and PDF generation:

```bash
# QR Code generation
composer require simplesoftwareio/simple-qrcode

# Barcode generation
composer require picqer/php-barcode-generator

# PDF generation (for routing slips)
composer require barryvdh/laravel-dompdf

# Optional: For file uploads and storage
composer require league/flysystem-aws-s3-v3
```

### 4. Run Migrations

```bash
# Run all migrations
php artisan migrate

# Seed database with sample data (optional)
php artisan db:seed
```

**Important**: The migrations must run in order:
1. `offices` table (creates offices)
2. `routes` table (creates routes)
3. `route_offices` table (creates route-office relationships)
4. `documents` table (creates documents)
5. `document_attachments` table (creates attachments)
6. `document_movements` table (creates movements)
7. `document_logs` table (creates audit logs)
8. `users` table update (adds office_id and role)

### 5. Build Assets

```bash
# Development
npm run dev

# Production
npm run build
```

### 6. Create Storage Link

```bash
php artisan storage:link
```

This creates a symbolic link from `public/storage` to `storage/app/public` for accessing uploaded files.

### 7. Start Development Server

```bash
# Terminal 1: Laravel server
php artisan serve

# Terminal 2: Queue worker (for async jobs)
php artisan queue:work

# Terminal 3: Vite dev server (if needed)
npm run dev
```

Access the application at: `http://localhost:8000`

## Initial Setup

### 1. Create Super Administrator

Create the first super administrator user:

```php
// In tinker: php artisan tinker
use App\Models\User;
use App\Models\Office;

$admin = User::create([
    'name' => 'Super Administrator',
    'email' => 'admin@example.com',
    'password' => bcrypt('SecurePassword123!'),
    'role' => 'super_admin',
    'office_id' => null,
    'is_active' => true,
]);
```

### 2. Create Offices

Create government offices:

```php
// In tinker: php artisan tinker
use App\Models\Office;

$offices = [
    ['code' => 'BAC-SEC', 'name' => 'BAC Secretariat', 'acronym' => 'BAC-SEC', 'display_order' => 1],
    ['code' => 'BUD-OFF', 'name' => 'Budget Office', 'acronym' => 'BUD-OFF', 'display_order' => 2],
    ['code' => 'LEG-OFF', 'name' => 'Legal Office', 'acronym' => 'LEG-OFF', 'display_order' => 3],
    ['code' => 'HEAD', 'name' => 'Head of Agency', 'acronym' => 'HEAD', 'display_order' => 4],
];

foreach ($offices as $office) {
    Office::create($office);
}
```

### 3. Create Office Users

Create one user per office:

```php
// In tinker: php artisan tinker
use App\Models\User;
use App\Models\Office;

$office = Office::where('code', 'BAC-SEC')->first();

$user = User::create([
    'name' => 'Office User Name',
    'email' => 'office@example.com',
    'password' => bcrypt('SecurePassword123!'),
    'role' => 'office_user',
    'office_id' => $office->id,
    'is_active' => true,
]);
```

### 4. Create Routes

Create document routing workflows:

```php
// In tinker: php artisan tinker
use App\Models\Route;
use App\Models\Office;
use App\Models\RouteOffice;

// Create route
$route = Route::create([
    'code' => 'STD-PROC-001',
    'name' => 'Standard Procurement Route',
    'description' => 'Standard route for competitive bidding',
    'procurement_type' => 'competitive_bidding',
    'min_amount' => 500000.00,
    'max_amount' => null,
    'is_active' => true,
    'version' => 1,
]);

// Add offices to route
$budgetOffice = Office::where('code', 'BUD-OFF')->first();
$bacSec = Office::where('code', 'BAC-SEC')->first();
$head = Office::where('code', 'HEAD')->first();

RouteOffice::create([
    'route_id' => $route->id,
    'office_id' => $budgetOffice->id,
    'sequence' => 1,
    'is_required' => true,
    'estimated_days' => 3,
]);

RouteOffice::create([
    'route_id' => $route->id,
    'office_id' => $bacSec->id,
    'sequence' => 2,
    'is_required' => true,
    'estimated_days' => 5,
]);

RouteOffice::create([
    'route_id' => $route->id,
    'office_id' => $head->id,
    'sequence' => 3,
    'is_required' => true,
    'estimated_days' => 2,
]);
```

## Database Seeders

Create seeders for initial data:

### OfficeSeeder

```php
php artisan make:seeder OfficeSeeder
```

### RouteSeeder

```php
php artisan make:seeder RouteSeeder
```

### UserSeeder

```php
php artisan make:seeder UserSeeder
```

Run seeders:

```bash
php artisan db:seed --class=OfficeSeeder
php artisan db:seed --class=RouteSeeder
php artisan db:seed --class=UserSeeder
```

## Testing

### Run Tests

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/DocumentTest.php
```

### Create Test Data

Use factories to create test data:

```php
// Create test offices
$office = Office::factory()->create();

// Create test routes
$route = Route::factory()->create();

// Create test documents
$document = Document::factory()->create([
    'route_id' => $route->id,
    'origin_office_id' => $office->id,
]);
```

## Production Deployment

### 1. Environment Configuration

Update `.env` for production:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bactracking.gov.ph

DB_CONNECTION=mysql
DB_HOST=your_production_host
DB_DATABASE=bac_tracking_prod
DB_USERNAME=your_production_user
DB_PASSWORD=your_production_password

QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=bac-documents
AWS_USE_PATH_STYLE_ENDPOINT=false
```

### 2. Optimize Application

```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Optimize autoloader
composer install --optimize-autoloader --no-dev

# Build production assets
npm run build
```

### 3. Set Up Queue Worker

Run queue worker as a background service:

```bash
php artisan queue:work --daemon
```

Or use Supervisor for automatic restarts:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/worker.log
```

### 4. Set Up Scheduled Tasks

Add to crontab:

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

### 5. Set Up Backups

Configure automated backups:

```bash
# Database backup (via Laravel Backup or custom script)
php artisan backup:run

# File backup (S3 or local storage)
# Configure in backup configuration
```

## Troubleshooting

### Migration Errors

If migrations fail:

```bash
# Rollback last migration
php artisan migrate:rollback

# Rollback all migrations
php artisan migrate:reset

# Re-run migrations
php artisan migrate --force
```

### Storage Issues

If storage link fails:

```bash
# Remove existing link
rm public/storage

# Recreate link
php artisan storage:link
```

### Permission Issues

Set correct permissions:

```bash
# Set ownership
chown -R www-data:www-data storage bootstrap/cache

# Set permissions
chmod -R 775 storage bootstrap/cache
```

## Next Steps

1. **Implement Controllers**: Create API controllers for document management
2. **Create Frontend**: Build React components for document tracking
3. **Implement Services**: Create business logic services
4. **Add Event Listeners**: Set up event listeners for audit logging
5. **Create Middleware**: Add middleware for office access control
6. **Write Tests**: Create comprehensive test suite
7. **Set Up Monitoring**: Configure logging and monitoring
8. **Performance Optimization**: Optimize database queries and caching

## Resources

- [Laravel Documentation](https://laravel.com/docs)
- [React Documentation](https://react.dev/)
- [Inertia.js Documentation](https://inertiajs.com/)
- [RA 9184 (Philippine Government Procurement Act)](https://www.officialgazette.gov.ph/2003/01/10/republic-act-no-9184/)

## Support

For issues or questions, refer to the main documentation in the `docs/` directory:

- [System Architecture](./docs/SYSTEM_ARCHITECTURE.md)
- [Database Schema](./docs/DATABASE_SCHEMA.md)
- [API Specification](./docs/API_SPECIFICATION.md)
- [Routing Logic](./docs/ROUTING_LOGIC.md)
- [Security & Audit](./docs/SECURITY_AUDIT.md)
- [QR/Barcode Implementation](./docs/QR_BARCODE_IMPLEMENTATION.md)

---

**Last Updated**: January 2024
**Version**: 1.0.0
