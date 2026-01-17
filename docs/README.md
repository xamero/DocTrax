# BAC Document Tracking System - Documentation

## Overview

This documentation provides comprehensive specifications for the Online Bids and Awards Committee (BAC) Document Tracking System. The system tracks procurement documents from preparation to final disposition, with complete audit logs, routing control, and public tracking visibility.

## Documentation Index

### 1. [System Architecture](./SYSTEM_ARCHITECTURE.md)
Complete system design including:
- Technology stack
- High-level architecture
- Core components
- User roles and permissions
- Document lifecycle
- Deployment considerations

### 2. [Database Schema](./DATABASE_SCHEMA.md)
Detailed database design:
- Entity relationship diagram
- Table definitions with SQL
- Indexes and constraints
- Sample queries
- Data integrity rules

### 3. [API Specification](./API_SPECIFICATION.md)
Complete REST API documentation:
- Base URL and authentication
- Request/response formats
- All endpoints with examples
- Error codes and handling
- Rate limiting

### 4. [Routing Logic](./ROUTING_LOGIC.md)
Dynamic routing system design:
- Route assignment logic
- Next/previous office calculation
- Conditional routing
- Status transitions
- Edge cases and validation

### 5. [Security & Audit](./SECURITY_AUDIT.md)
Security and compliance documentation:
- Authentication and authorization
- Data protection measures
- Immutable audit logging
- RA 9184 compliance
- Security best practices

### 6. [QR Code & Barcode Implementation](./QR_BARCODE_IMPLEMENTATION.md)
QR/Barcode generation specifications:
- QR code implementation
- Barcode generation
- Routing slip creation
- Public tracking integration

## Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 20+
- MySQL 8.0+ or PostgreSQL 13+
- Redis (for queues and caching)

### Installation

1. **Install Dependencies**:
```bash
composer install
npm install
```

2. **Environment Setup**:
```bash
cp .env.example .env
php artisan key:generate
```

3. **Database Setup**:
```bash
php artisan migrate
php artisan db:seed
```

4. **Build Assets**:
```bash
npm run build
```

5. **Start Development Server**:
```bash
php artisan serve
npm run dev
```

### Required Composer Packages

Install these packages for full functionality:

```bash
# QR Code generation
composer require simplesoftwareio/simple-qrcode

# Barcode generation
composer require picqer/php-barcode-generator

# PDF generation (for routing slips)
composer require barryvdh/laravel-dompdf
```

## System Features

### Core Features

1. **Document Registration**
   - Generate unique tracking numbers
   - Assign routes dynamically
   - Generate QR codes and barcodes
   - Create routing slips

2. **Dynamic Routing**
   - Route-based workflow (no hard-coded logic)
   - Conditional office routing
   - Route versioning for historical integrity

3. **Office Workflow**
   - Receive documents
   - Review and approve
   - Forward to next office
   - Return for correction

4. **Public Tracking**
   - QR code scanning
   - Barcode scanning
   - Public tracking page (no login)
   - Privacy-filtered information

5. **Audit Trail**
   - Immutable logs
   - Complete document history
   - User action tracking
   - Performance metrics

### User Roles

- **Super Administrator**: Full system access, route management, audit reports
- **Office User**: View office documents, receive/forward documents, add remarks
- **Public User**: Track documents via QR/Barcode (read-only)

## Architecture Highlights

### Technology Stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: React 19 with TypeScript
- **Framework**: Inertia.js for SPA experience
- **Database**: MySQL/PostgreSQL
- **Authentication**: Laravel Fortify
- **File Storage**: Laravel Filesystem (S3 compatible)

### Key Design Principles

1. **Audit-Ready**: Immutable logs for all document movements
2. **Dynamic Routing**: Route-based workflow (no hard-coded office logic)
3. **Security**: Role-based access control with office-level isolation
4. **Transparency**: Public tracking without exposing sensitive information
5. **Scalability**: Support for multiple procurement types and routes
6. **Compliance**: RA 9184 (Philippine Government Procurement Act) compliant

## Database Schema

### Core Tables

- `offices` - Government offices/departments
- `users` - System users (one per office + admin)
- `routes` - Document routing workflows
- `route_offices` - Office sequence in routes
- `documents` - Procurement documents
- `document_attachments` - File attachments
- `document_movements` - Document routing history
- `document_logs` - Complete audit trail (immutable)

See [Database Schema](./DATABASE_SCHEMA.md) for detailed definitions.

## API Endpoints

### Public Endpoints

- `GET /api/public/track/{tracking_number}` - Public tracking (no auth)

### Authenticated Endpoints

**Document Management**:
- `GET /api/documents` - List documents
- `POST /api/documents` - Register document
- `GET /api/documents/{id}` - View document
- `POST /api/documents/{id}/attachments` - Upload attachment

**Document Actions**:
- `POST /api/documents/{id}/receive` - Receive document
- `POST /api/documents/{id}/forward` - Forward document
- `POST /api/documents/{id}/return` - Return document
- `POST /api/documents/{id}/action` - Record action

**Route Management** (Admin):
- `GET /api/routes` - List routes
- `POST /api/routes` - Create route
- `PUT /api/routes/{id}` - Update route

**Audit & Reports**:
- `GET /api/audit/documents/{id}` - Document audit trail
- `GET /api/reports/performance` - Office performance

See [API Specification](./API_SPECIFICATION.md) for complete documentation.

## Security Features

1. **Authentication**: Laravel Fortify with session-based auth
2. **Authorization**: Role-based access control (RBAC)
3. **Data Protection**: Encrypted file storage, HTTPS enforcement
4. **Audit Logging**: Immutable logs with IP tracking
5. **Input Validation**: Server-side validation on all inputs
6. **Rate Limiting**: Public (10/min) and authenticated (60/min)

See [Security & Audit](./SECURITY_AUDIT.md) for detailed information.

## Compliance

### RA 9184 (Philippine Government Procurement Act)

- ✅ Document tracking transparency
- ✅ Public access to document status
- ✅ Complete audit trail
- ✅ Route standardization
- ✅ Time-based performance metrics

## Development Guidelines

### Code Structure

```
app/
├── Models/          # Eloquent models
├── Services/        # Business logic services
├── Http/
│   ├── Controllers/ # API controllers
│   └── Middleware/  # Custom middleware
└── Events/          # Event classes

database/
├── migrations/      # Database migrations
└── seeders/         # Database seeders

resources/
├── js/             # React/TypeScript frontend
└── views/          # Blade templates
```

### Naming Conventions

- **Models**: PascalCase (e.g., `Document`, `RouteOffice`)
- **Controllers**: PascalCase + Controller suffix
- **Services**: PascalCase + Service suffix
- **Migrations**: snake_case with timestamp prefix

### Testing

- Unit tests for models and services
- Feature tests for API endpoints
- Integration tests for document lifecycle

## Deployment

### Production Requirements

- PHP 8.2+
- MySQL 8.0+ or PostgreSQL 13+
- Redis (queues and caching)
- Web server: Nginx/Apache
- Storage: 100GB+ (for documents)

### Environment Variables

```env
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=mysql
QUEUE_CONNECTION=redis
FILESYSTEM_DISK=s3
SESSION_DRIVER=redis
CACHE_DRIVER=redis
```

### Deployment Steps

1. Set up production environment
2. Configure environment variables
3. Run migrations: `php artisan migrate --force`
4. Build assets: `npm run build`
5. Set up queue worker: `php artisan queue:work`
6. Configure web server (Nginx/Apache)
7. Set up SSL certificate
8. Configure backups

## Support & Maintenance

### Backup Strategy

- Database: Daily automated backups
- Files: Daily S3 backups
- Retention: 30 days rolling + monthly archives

### Monitoring

- Application logs: Laravel logging
- Performance monitoring: Application performance monitoring (APM)
- Error tracking: Error tracking service (e.g., Sentry)
- Uptime monitoring: Uptime monitoring service

## Future Enhancements

1. Email/SMS notifications for status changes
2. Mobile app for document scanning
3. Advanced analytics dashboard
4. Integration with eProcurement systems
5. Digital signatures
6. Multi-language support (English/Tagalog)
7. Workflow automation (auto-forward based on rules)
8. Document versioning

## License

This system is designed for Philippine government use and complies with RA 9184 (Government Procurement Act).

## Contact

For questions or issues regarding this system, please contact the development team.

---

**Last Updated**: January 2024
**Version**: 1.0.0
**Status**: Design Specification Phase
