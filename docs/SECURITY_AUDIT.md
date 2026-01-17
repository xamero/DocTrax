# BAC Document Tracking System - Security & Audit Considerations

## Security Requirements

### 1. Authentication

**Laravel Fortify Integration**:
- Session-based authentication
- Password requirements: 12+ characters, mixed case, numbers, symbols
- Account lockout after 5 failed attempts (15-minute lockout)
- Remember token support
- Two-factor authentication (optional, via Laravel Fortify)

**Password Policy**:
```php
// Minimum requirements
- Length: 12 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character
```

### 2. Authorization (RBAC)

**Role-Based Access Control**:

| Role | Permissions |
|------|-------------|
| `super_admin` | Full system access, route management, all documents, audit reports |
| `office_user` | View office documents, receive documents, forward documents, add remarks |
| `public` (unauthenticated) | Track documents via QR/Barcode (read-only) |

**Office-Level Isolation**:
- Office users can only access documents assigned to their office
- Enforced at database query level (scope filtering)
- API endpoints validate office access

### 3. Data Protection

**File Storage**:
- Encrypted storage for sensitive attachments
- Files stored in `storage/app/documents/` (local) or S3 (production)
- Access control via signed URLs for attachments
- Virus scanning recommended for uploads

**Database Security**:
- SQL injection prevention (Laravel ORM/Eloquent)
- Parameterized queries only
- No raw SQL queries without parameter binding

**XSS Protection**:
- React escapes content by default
- Laravel CSRF protection for all state-changing operations
- Content Security Policy headers

**HTTPS Enforcement**:
- Force HTTPS in production (`APP_ENV=production`)
- Secure cookies (httponly, secure flags)
- HSTS headers

### 4. Input Validation

**Validation Rules**:
- All user inputs validated server-side
- Laravel Form Requests for complex validation
- Whitelist approach (only allow known fields)
- File upload validation (type, size, extension)

**Example Validation**:
```php
// Document registration
'title' => 'required|string|max:500',
'amount' => 'required|numeric|min:0',
'route_id' => 'required|exists:routes,id',
'procurement_type' => 'required|in:shopping,small_value,competitive_bidding,...',

// File upload
'file' => 'required|file|max:51200|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
```

### 5. Rate Limiting

**Public Endpoints**:
- 10 requests per minute per IP address
- Prevents abuse and scraping

**Authenticated Endpoints**:
- 60 requests per minute per user
- Prevents automated attacks

**File Uploads**:
- 5 uploads per minute per user
- Prevents storage abuse

## Audit Logging System

### 1. Immutable Audit Trail

**Design Principles**:
- Logs are **never updated or deleted**
- All document activities are logged
- Timestamps include microseconds for precision
- IP addresses and user agents logged

**Log Entry Structure**:
```php
DocumentLog {
    id
    document_id
    user_id (nullable - for public/system actions)
    office_id
    to_office_id (nullable)
    action_type
    action_description
    previous_status
    new_status
    remarks (nullable)
    ip_address
    user_agent
    elapsed_time_seconds (nullable)
    metadata (JSON - additional context)
    created_at (immutable - never updated)
}
```

### 2. Logged Events

| Event Type | Trigger | Logged Information |
|------------|---------|-------------------|
| `document_registered` | Document created | User, Office, Route, Timestamp |
| `document_received` | Office receives document | From Office, To Office, User, Timestamp, Elapsed Time |
| `document_reviewed` | Office takes action | Office, User, Action Type, Remarks, Timestamp |
| `document_forwarded` | Document sent to next office | From Office, To Office, User, Timestamp |
| `document_returned` | Document returned | From Office, To Office, Reason, User, Timestamp |
| `document_completed` | Route finished | Last Office, User, Total Duration, Timestamp |
| `document_status_changed` | Status update | Old Status, New Status, User, Timestamp |
| `attachment_uploaded` | File uploaded | Document, User, File Info, Timestamp |
| `attachment_deleted` | File deleted | Document, User, File Info, Timestamp |
| `document_viewed` | Document viewed | User, Office, Timestamp |
| `tracking_viewed` | Public tracking accessed | IP Address, User Agent, Timestamp |

### 3. Logging Implementation

**Automatic Logging via Events**:

```php
// Document received event
DocumentReceived::dispatch($document, $office, $user, $elapsedTime);

// Event listener
class LogDocumentReceived
{
    public function handle(DocumentReceived $event)
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->office->id,
            'action_type' => 'document_received',
            'action_description' => "Document received by {$event->office->name}",
            'previous_status' => 'in_transit',
            'new_status' => 'received',
            'elapsed_time_seconds' => $event->elapsedTime,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
```

**Manual Logging**:

```php
// For custom actions
DocumentLog::create([
    'document_id' => $document->id,
    'user_id' => auth()->id(),
    'office_id' => auth()->user()->office_id,
    'action_type' => 'document_reviewed',
    'action_description' => 'Document reviewed and approved',
    'previous_status' => $document->status,
    'new_status' => 'approved',
    'remarks' => $remarks,
    'ip_address' => request()->ip(),
    'user_agent' => request()->userAgent(),
]);
```

### 4. Audit Report Capabilities

**Full Document History**:
- Chronological list of all actions
- User and office tracking
- Status change timeline
- Elapsed time per office

**Office Performance Metrics**:
- Average processing time per office
- Documents processed per period
- On-time completion rate
- Return rate

**Route Efficiency Analysis**:
- Average route completion time
- Bottleneck identification
- Office processing times comparison

**User Activity Reports**:
- Actions per user
- Documents handled per user
- Login activity
- System access logs

### 5. Data Retention

**Active Documents**:
- Indefinite retention (until completion)

**Completed Documents**:
- 7 years minimum (Philippine audit requirements)
- Soft delete (preserve audit trail)

**Audit Logs**:
- 10 years minimum (compliance requirement)
- Immutable (never deleted)
- Archived after 7 years for performance

**Deleted Offices/Routes**:
- Soft delete (preserve history)
- Historical documents unaffected

## RA 9184 Compliance

### Government Procurement Act Requirements

**Transparency**:
- ✅ Public tracking of document status
- ✅ Complete audit trail
- ✅ Document movement visibility

**Accountability**:
- ✅ User action tracking
- ✅ Office performance metrics
- ✅ Time-based reporting

**Documentation**:
- ✅ Complete document history
- ✅ Attachment management
- ✅ Routing slip generation

**Audit Trail**:
- ✅ Immutable logs
- ✅ User and office tracking
- ✅ Timestamp precision

## Security Best Practices

### 1. Environment Configuration

```env
# Production
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bactracking.gov.ph

# Security
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=strict

# File Storage
FILESYSTEM_DISK=s3
AWS_BUCKET=bac-documents-secure

# Database
DB_CONNECTION=mysql
DB_SSL_MODE=require
```

### 2. Middleware Stack

```php
// Global middleware
- EncryptCookies
- AddQueuedCookiesToResponse
- StartSession
- Authenticate (conditional)
- VerifyCsrfToken (state-changing routes)
- PreventRequestsDuringMaintenance

// Route middleware
- auth:web (protected routes)
- role:super_admin (admin routes)
- office_access (office user routes)
- throttle:60,1 (rate limiting)
```

### 3. API Security

- API authentication via Laravel Sanctum (optional)
- Rate limiting per IP and user
- Request validation on all endpoints
- CORS configuration for public API
- API versioning for future changes

### 4. File Upload Security

**Validation**:
- File type whitelist
- File size limits (50MB)
- File extension validation
- MIME type verification

**Storage**:
- Files stored outside web root
- Access via signed URLs
- Virus scanning integration
- Secure file naming (UUID-based)

### 5. Error Handling

**Production Errors**:
- Generic error messages (no stack traces)
- Error logging to secure channel
- Alert notifications for critical errors
- No sensitive data in error responses

### 6. Monitoring & Alerts

**Security Events**:
- Failed login attempts
- Unauthorized access attempts
- Rate limit violations
- Suspicious activity patterns

**System Events**:
- Database connection failures
- File storage issues
- High error rates
- Performance degradation

## Compliance Checklist

- [x] Complete audit trail for all document activities
- [x] Immutable logs (no updates/deletes)
- [x] User action tracking (who, when, what)
- [x] Office-level data isolation
- [x] Public tracking visibility (without sensitive data)
- [x] Route-based workflow (no hard-coded logic)
- [x] Historical data integrity
- [x] Password security requirements
- [x] HTTPS enforcement (production)
- [x] File encryption (sensitive documents)
- [x] Rate limiting (public and authenticated)
- [x] Input validation (all user inputs)
- [x] XSS and SQL injection prevention
- [x] RA 9184 compliance features
