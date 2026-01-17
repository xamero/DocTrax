# BAC Document Tracking System - System Architecture

## 1. Overview

The Online Bids and Awards Committee (BAC) Document Tracking System is a secure, web-based application designed to track procurement documents from preparation to final disposition, with complete audit logs, routing control, and public tracking visibility.

### 1.1 Technology Stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: React 19 with TypeScript
- **Framework**: Inertia.js for seamless SPA experience
- **Database**: MySQL/PostgreSQL (configurable)
- **Authentication**: Laravel Fortify
- **QR/Barcode Generation**: PHP libraries (simplesoftwareio/simple-qrcode, picqer/php-barcode-generator)
- **File Storage**: Laravel Filesystem (S3 compatible)

### 1.2 System Principles

- **Audit-Ready**: Immutable logs for all document movements
- **Dynamic Routing**: Route-based workflow (no hard-coded office logic)
- **Security**: Role-based access control with office-level isolation
- **Transparency**: Public tracking without exposing sensitive information
- **Scalability**: Support for multiple procurement types and routes
- **Compliance**: RA 9184 (Philippine Government Procurement Act) compliant

---

## 2. System Architecture

### 2.1 High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    Client Layer (Browser)                    │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Admin UI   │  │  Office UI   │  │  Public UI   │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                          │
                          │ HTTPS/API
                          ▼
┌─────────────────────────────────────────────────────────────┐
│                   Application Layer (Laravel)                │
│  ┌──────────────────────────────────────────────────────┐   │
│  │         Inertia.js Server (SSR Support)              │   │
│  └──────────────────────────────────────────────────────┘   │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │Document  │  │ Routing  │  │  Audit   │  │   QR/    │   │
│  │Controller│  │Controller│  │Controller│  │  Barcode │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │Document  │  │  Route   │  │ Document │  │  Office  │   │
│  │  Service │  │  Service │  │   Log    │  │  Service │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
└─────────────────────────────────────────────────────────────┘
                          │
                          │ ORM
                          ▼
┌─────────────────────────────────────────────────────────────┐
│                      Database Layer                          │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │documents │  │  routes  │  │doc_logs  │  │ offices  │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │doc_attach│  │route_off│  │doc_movem │  │  users   │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
└─────────────────────────────────────────────────────────────┘
                          │
                          │ Storage API
                          ▼
┌─────────────────────────────────────────────────────────────┐
│                    Storage Layer                             │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐                 │
│  │Documents │  │   QR     │  │ Barcodes │                 │
│  │  (Files) │  │  Codes   │  │   (PNG)  │                 │
│  └──────────┘  └──────────┘  └──────────┘                 │
└─────────────────────────────────────────────────────────────┘
```

### 2.2 Core Components

#### 2.2.1 Document Management Module
- Document registration and metadata management
- Attachment handling
- Status tracking
- QR/Barcode generation

#### 2.2.2 Routing Module
- Dynamic route definition
- Route assignment to documents
- Office sequence management
- Route versioning (for historical integrity)

#### 2.2.3 Tracking Module
- Real-time document location tracking
- Movement logging
- Elapsed time calculation
- Status updates

#### 2.2.4 Audit Module
- Immutable activity logs
- User action tracking
- Time-based reporting
- Performance analytics

#### 2.2.5 Public Tracking Module
- QR/Barcode scanning
- Public tracking page (no authentication)
- Read-only document status display
- Privacy-filtered information

---

## 3. Database Schema Design

### 3.1 Entity Relationship Overview

```
offices ──┐
          │
          ├──> users (1:1)
          │
          ├──> route_offices (1:N) ──> routes (N:1)
          │
documents ──┼──> route_assignments (N:1) ──> routes
          │
          ├──> document_attachments (1:N)
          │
          ├──> document_movements (1:N)
          │       │
          │       └──> offices (from/to)
          │
          └──> document_logs (1:N)
                  │
                  └──> users
```

### 3.2 Key Tables

1. **offices** - Government offices/departments
2. **users** - System users (one per office + admin)
3. **routes** - Document routing workflows
4. **route_offices** - Office sequence in routes
5. **documents** - Procurement documents
6. **document_attachments** - File attachments
7. **document_movements** - Document routing history
8. **document_logs** - Complete audit trail

See `DATABASE_SCHEMA.md` for detailed table structures.

---

## 4. User Roles & Permissions

### 4.1 Role Hierarchy

```
Super Administrator
    │
    ├──> Can manage all routes
    ├──> Can manage all offices
    ├──> Can manage all users
    ├──> Can view all documents
    ├──> Can access audit reports
    └──> Can modify system settings

Office User (per office)
    │
    ├──> Can view documents assigned to their office
    ├──> Can receive documents
    ├──> Can take action on documents
    ├──> Can forward documents to next office
    ├──> Can view document history
    └──> Cannot modify routes or offices

Public User (unauthenticated)
    │
    ├──> Can track documents via QR/Barcode
    ├──> Can view public document status
    └──> Cannot access internal actions or notes
```

### 4.2 Permission Matrix

| Action | Super Admin | Office User | Public |
|--------|-------------|-------------|--------|
| Create Routes | ✅ | ❌ | ❌ |
| Edit Routes | ✅ | ❌ | ❌ |
| Register Documents | ✅ | ✅* | ❌ |
| Receive Documents | ✅ | ✅** | ❌ |
| Forward Documents | ✅ | ✅** | ❌ |
| View All Documents | ✅ | ❌ | ❌ |
| View Office Documents | ✅ | ✅** | ❌ |
| Track Document (Public) | ✅ | ✅ | ✅ |
| View Audit Logs | ✅ | ❌ | ❌ |
| Manage Offices | ✅ | ❌ | ❌ |
| Manage Users | ✅ | ❌ | ❌ |

*Only for documents originating from their office
**Only for documents assigned to their office

---

## 5. Document Lifecycle

### 5.1 Document States

```
DRAFT ──> REGISTERED ──> IN_TRANSIT ──> RECEIVED ──> UNDER_REVIEW
                                                        │
                                                        ├──> RETURNED ──> (Back to origin)
                                                        │
                                                        └──> APPROVED ──> FORWARDED ──> ...
                                                                                        │
                                                                                        └──> COMPLETED
```

### 5.2 State Transitions

1. **DRAFT**: Document being prepared (pre-registration)
2. **REGISTERED**: Document registered in system with tracking number
3. **IN_TRANSIT**: Document forwarded to next office
4. **RECEIVED**: Document received by office
5. **UNDER_REVIEW**: Office reviewing the document
6. **APPROVED**: Office approved the document
7. **RETURNED**: Document returned to previous office for correction
8. **FORWARDED**: Document forwarded to next office in route
9. **COMPLETED**: Document completed entire route

### 5.3 Lifecycle Flow

```
[Document Preparation]
        │
        ▼
[Registration]
    - Generate tracking number
    - Assign route
    - Generate QR/Barcode
    - Create routing slip
        │
        ▼
[First Office Assignment]
    - Set status: IN_TRANSIT
    - Log movement
        │
        ▼
[Office Receives]
    - Set status: RECEIVED
    - Log: date, time, office, user
    - Calculate elapsed time
    - Set status: UNDER_REVIEW
        │
        ├─── [Office Action: Approve]
        │       │
        │       ▼
        │   [Forward to Next Office]
        │       - Update current_office_id
        │       - Set status: FORWARDED
        │       - Log movement
        │       - If last office: COMPLETED
        │
        └─── [Office Action: Return]
                │
                ▼
            [Return to Previous Office]
                - Update current_office_id
                - Set status: RETURNED
                - Log movement
```

---

## 6. Routing Logic Design

### 6.1 Dynamic Route Structure

Routes are defined as sequences of offices with optional conditions:

```
Route: "Standard Procurement Route"
┌─────────────────────────────────────────────────┐
│ Sequence │ Office              │ Required       │
├─────────────────────────────────────────────────┤
│ 1        │ Budget Office       │ Yes            │
│ 2        │ BAC Secretariat     │ Yes            │
│ 3        │ BAC Chairman        │ Yes            │
│ 4        │ Legal Office        │ Conditional    │
│ 5        │ Head of Agency      │ Yes            │
└─────────────────────────────────────────────────┘
```

### 6.2 Route Assignment

- Routes are assigned at document registration
- Route assignment is immutable (for audit trail)
- If route is modified later, existing documents keep original route
- New documents use updated route

### 6.3 Next Office Calculation

**Algorithm**:
```
1. Get document's assigned route
2. Get current office position in route sequence
3. Find next office with sequence > current
4. If none, document is COMPLETED
5. If conditional office, check conditions
```

**Implementation**:
```php
function getNextOffice(Document $document): ?Office
{
    $route = $document->route;
    $currentPosition = $document->currentOffice->sequence_in_route;
    
    $nextRouteOffice = $route->offices()
        ->where('sequence', '>', $currentPosition)
        ->where('is_active', true)
        ->orderBy('sequence')
        ->first();
    
    return $nextRouteOffice?->office;
}
```

---

## 7. QR Code & Barcode Implementation

### 7.1 QR Code Generation

**Content Format**:
```
{base_url}/track/{tracking_number}

Example: https://bactracking.gov.ph/track/BAC-2024-001234
```

**Specifications**:
- Format: PNG image
- Size: 200x200px (minimum)
- Error Correction: High (Level H)
- Encoding: UTF-8

**Storage**:
- Store in `storage/app/public/qrcodes/{tracking_number}.png`
- Generate on document registration
- Regenerate if tracking number changes (rare)

### 7.2 Barcode Generation

**Content Format**:
```
Tracking number only: BAC-2024-001234
```

**Specifications**:
- Format: Code 128
- Image: PNG
- Size: Variable width, 60px height
- Resolution: 300 DPI

**Storage**:
- Store in `storage/app/public/barcodes/{tracking_number}.png`
- Generate alongside QR code

### 7.3 Routing Slip Generation

**PDF Content**:
- Document tracking number (large, prominent)
- QR Code (top right)
- Barcode (below QR code)
- Document title
- Procurement type
- Amount
- Originating office
- Current status
- Route sequence (visual timeline)
- Registration date

---

## 8. Public Tracking Page

### 8.1 Access Points

1. **QR Code Scan**: Redirects to `/track/{tracking_number}`
2. **Barcode Scan**: Redirects to `/track/{tracking_number}` (barcode reader converts to tracking number)
3. **Manual Entry**: User enters tracking number at `/track`

### 8.2 Displayed Information (Public View)

✅ **Visible**:
- Document tracking number
- Document title
- Current office
- Current status
- Last action date/time
- Document movement timeline (office sequence only)
- Registration date

❌ **Hidden**:
- Internal remarks/notes
- User names
- Office-specific actions
- Sensitive procurement details
- Attachment files
- Route changes history

### 8.3 Security Considerations

- No authentication required
- Rate limiting: 10 requests per minute per IP
- Tracking number validation (format: BAC-YYYY-NNNNNN)
- No sensitive data exposure
- Log all public tracking requests (for analytics)

---

## 9. Audit Logging System

### 9.1 Logged Events

Every document action creates an immutable log entry:

| Event Type | Trigger | Logged Data |
|------------|---------|-------------|
| DOCUMENT_REGISTERED | Document creation | User, Office, Route, Timestamp |
| DOCUMENT_RECEIVED | Office receives doc | From Office, To Office, User, Timestamp, Elapsed Time |
| DOCUMENT_REVIEWED | Office takes action | Office, User, Action Type, Remarks, Timestamp |
| DOCUMENT_FORWARDED | Document sent | From Office, To Office, User, Timestamp |
| DOCUMENT_RETURNED | Document returned | From Office, To Office, Reason, User, Timestamp |
| DOCUMENT_COMPLETED | Route finished | Last Office, User, Total Duration, Timestamp |
| DOCUMENT_STATUS_CHANGED | Status update | Old Status, New Status, User, Timestamp |

### 9.2 Log Structure

```php
DocumentLog {
    id
    document_id
    user_id (nullable - for public actions)
    office_id (from)
    to_office_id (nullable)
    action_type
    action_description
    previous_status
    new_status
    remarks (nullable)
    ip_address
    user_agent
    elapsed_time_seconds (nullable)
    created_at
}
```

### 9.3 Audit Report Capabilities

- Full document history (chronological)
- Office performance (average processing time)
- Route efficiency analysis
- User activity reports
- Document status distribution
- Bottleneck identification

---

## 10. Security & Compliance

### 10.1 Security Measures

1. **Authentication**
   - Laravel Fortify with session-based auth
   - Password requirements: 12+ chars, mixed case, numbers, symbols
   - Account lockout after 5 failed attempts

2. **Authorization**
   - Role-based access control (RBAC)
   - Office-level data isolation
   - Resource-level permissions

3. **Data Protection**
   - Encrypted file storage for attachments
   - SQL injection prevention (Laravel ORM)
   - XSS protection (React + Laravel CSRF)
   - HTTPS enforced (production)

4. **Audit Trail**
   - Immutable logs (no updates/deletes)
   - IP address tracking
   - User agent logging
   - Timestamp precision (microseconds)

### 10.2 RA 9184 Compliance

- Document tracking transparency
- Public access to document status
- Complete audit trail
- Route standardization
- Time-based performance metrics

### 10.3 Data Retention

- Active documents: Indefinite
- Completed documents: 7 years minimum
- Audit logs: 10 years minimum
- Deleted offices/routes: Soft delete (preserve history)

---

## 11. API Endpoints

### 11.1 Public Endpoints

```
GET  /track/{tracking_number}        - Public tracking page
GET  /api/public/track/{tracking_number} - Public tracking API (JSON)
```

### 11.2 Authenticated Endpoints

**Document Management**:
```
GET    /api/documents                - List documents (office filter)
POST   /api/documents                - Register new document
GET    /api/documents/{id}           - View document details
PUT    /api/documents/{id}           - Update document (limited)
POST   /api/documents/{id}/attach    - Upload attachment
```

**Document Actions**:
```
POST   /api/documents/{id}/receive   - Receive document
POST   /api/documents/{id}/forward   - Forward to next office
POST   /api/documents/{id}/return    - Return to previous office
POST   /api/documents/{id}/action    - Record action
```

**Routing Management** (Admin):
```
GET    /api/routes                   - List all routes
POST   /api/routes                   - Create route
GET    /api/routes/{id}              - View route details
PUT    /api/routes/{id}              - Update route
DELETE /api/routes/{id}              - Deactivate route
POST   /api/routes/{id}/offices      - Add office to route
```

**Audit & Reports**:
```
GET    /api/audit/documents/{id}     - Document audit trail
GET    /api/reports/performance      - Office performance report
GET    /api/reports/bottlenecks      - Bottleneck analysis
```

See `API_SPECIFICATION.md` for detailed endpoint documentation.

---

## 12. Deployment Considerations

### 12.1 Server Requirements

- PHP 8.2+
- MySQL 8.0+ or PostgreSQL 13+
- Redis (for queues and caching)
- Node.js 20+ (for build)
- Web server: Nginx/Apache
- Storage: 100GB+ (for documents and attachments)

### 12.2 Environment Variables

```env
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=mysql
QUEUE_CONNECTION=redis
FILESYSTEM_DISK=s3  # or local
AWS_BUCKET=bac-documents
SESSION_DRIVER=redis
CACHE_DRIVER=redis
```

### 12.3 Backup Strategy

- Database: Daily automated backups
- Files: Daily S3 backups
- Retention: 30 days rolling + monthly archives

---

## 13. Future Enhancements

1. Email/SMS notifications for document status changes
2. Mobile app for document scanning
3. Advanced analytics dashboard
4. Integration with eProcurement systems
5. Digital signatures
6. Multi-language support (English/Tagalog)
7. Workflow automation (auto-forward based on rules)
8. Document versioning

---

## 14. Implementation Phases

### Phase 1: Core Infrastructure (Weeks 1-2)
- Database schema implementation
- User authentication and roles
- Basic office and route management

### Phase 2: Document Management (Weeks 3-4)
- Document registration
- QR/Barcode generation
- Attachment handling

### Phase 3: Tracking System (Weeks 5-6)
- Document movement tracking
- Office receiving/forwarding
- Status management

### Phase 4: Public Tracking (Week 7)
- Public tracking page
- QR/Barcode scanning
- Privacy filtering

### Phase 5: Audit & Reports (Week 8)
- Complete audit logging
- Performance reports
- Analytics dashboard

### Phase 6: Testing & Deployment (Weeks 9-10)
- Comprehensive testing
- Security audit
- Production deployment
- User training
