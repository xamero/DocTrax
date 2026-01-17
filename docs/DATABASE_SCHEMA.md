# BAC Document Tracking System - Database Schema

## Entity Relationship Diagram

```
┌─────────────┐
│   offices   │◄─────┐
└─────────────┘      │
     │               │
     │ 1             │ N
     │               │
┌─────────────┐      │    ┌─────────────┐
│    users    │      │    │route_offices│
└─────────────┘      │    └─────────────┘
     │               │         │
     │ N             │         │ N
     │               │         │
┌─────────────┐      │         │ 1
│documents    │──────┘         │
└─────────────┘                │
     │                         │
     │ 1                       │
     │                         │
     ├──► document_attachments │
     │                         │
     ├──► document_movements ──┘
     │         │
     │         │ N
     │         │
     └──► document_logs
               │
               │ N
               │
          ┌─────────────┐
          │    users    │
          └─────────────┘

┌─────────────┐      ┌─────────────┐
│   routes    │◄─────│route_offices│
└─────────────┘      └─────────────┘
     │                      │
     │ 1                    │ N
     │                      │
┌─────────────┐             │
│documents    │─────────────┘
└─────────────┘
```

## Table Definitions

### 1. offices

Government offices/departments that handle procurement documents.

```sql
CREATE TABLE offices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Office code (e.g., BAC-SEC, BUD-OFF)',
    name VARCHAR(255) NOT NULL COMMENT 'Office full name',
    acronym VARCHAR(50) NOT NULL COMMENT 'Office acronym',
    description TEXT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL COMMENT 'Soft delete for audit trail',
    
    INDEX idx_code (code),
    INDEX idx_active (is_active),
    INDEX idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Sample Data**:
```sql
INSERT INTO offices (code, name, acronym, display_order) VALUES
('BAC-SEC', 'BAC Secretariat', 'BAC-SEC', 1),
('BUD-OFF', 'Budget Office', 'BUD-OFF', 2),
('LEG-OFF', 'Legal Office', 'LEG-OFF', 3),
('HEAD', 'Head of Agency', 'HEAD', 4);
```

---

### 2. users

System users. One user per office plus administrators.

```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    office_id BIGINT UNSIGNED NULL COMMENT 'NULL for admin users',
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'office_user') NOT NULL DEFAULT 'office_user',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_office (office_id),
    INDEX idx_role (role),
    INDEX idx_active (is_active),
    
    CONSTRAINT unique_office_user UNIQUE (office_id, role) 
        WHERE office_id IS NOT NULL AND role = 'office_user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Constraints**:
- Office users must have an `office_id`
- Super admins can have `NULL` office_id
- Only one active office user per office

---

### 3. routes

Document routing workflows. Defines the sequence of offices a document should follow.

```sql
CREATE TABLE routes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE COMMENT 'Route code (e.g., STD-PROC-001)',
    name VARCHAR(255) NOT NULL COMMENT 'Route name',
    description TEXT NULL,
    procurement_type ENUM('shopping', 'small_value', 'competitive_bidding', 'negotiated', 'repeat_order', 'emergency') NULL,
    min_amount DECIMAL(15,2) NULL COMMENT 'Minimum amount for this route',
    max_amount DECIMAL(15,2) NULL COMMENT 'Maximum amount for this route',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    version INT NOT NULL DEFAULT 1 COMMENT 'Route version for historical tracking',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_code (code),
    INDEX idx_active (is_active),
    INDEX idx_procurement_type (procurement_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Sample Data**:
```sql
INSERT INTO routes (code, name, procurement_type, min_amount, max_amount) VALUES
('STD-PROC-001', 'Standard Procurement Route', 'competitive_bidding', 500000.00, NULL),
('SV-PROC-001', 'Small Value Procurement Route', 'small_value', 50000.00, 500000.00);
```

---

### 4. route_offices

Defines the sequence of offices within a route.

```sql
CREATE TABLE route_offices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_id BIGINT UNSIGNED NOT NULL,
    office_id BIGINT UNSIGNED NOT NULL,
    sequence INT NOT NULL COMMENT 'Order in route (1, 2, 3, ...)',
    is_required BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Must visit this office',
    is_conditional BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Conditional routing',
    condition_logic TEXT NULL COMMENT 'JSON: conditions for routing',
    estimated_days INT NULL COMMENT 'Estimated processing days',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE,
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE CASCADE,
    UNIQUE KEY unique_route_office_sequence (route_id, sequence),
    INDEX idx_route (route_id),
    INDEX idx_office (office_id),
    INDEX idx_sequence (sequence),
    
    CONSTRAINT unique_route_office UNIQUE (route_id, office_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Sample Data** (Standard Procurement Route):
```sql
INSERT INTO route_offices (route_id, office_id, sequence, is_required, estimated_days) VALUES
(1, 2, 1, TRUE, 3),  -- Budget Office (sequence 1)
(1, 1, 2, TRUE, 5),  -- BAC Secretariat (sequence 2)
(1, 3, 3, FALSE, 2), -- Legal Office (optional, sequence 3)
(1, 4, 4, TRUE, 2);  -- Head of Agency (sequence 4)
```

---

### 5. documents

Main procurement documents being tracked.

```sql
CREATE TABLE documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_number VARCHAR(50) NOT NULL UNIQUE COMMENT 'BAC-YYYY-NNNNNN',
    title VARCHAR(500) NOT NULL,
    description TEXT NULL,
    procurement_type ENUM('shopping', 'small_value', 'competitive_bidding', 'negotiated', 'repeat_order', 'emergency') NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    route_id BIGINT UNSIGNED NOT NULL COMMENT 'Assigned route (immutable after registration)',
    origin_office_id BIGINT UNSIGNED NOT NULL COMMENT 'Originating office',
    current_office_id BIGINT UNSIGNED NULL COMMENT 'Current office (NULL if completed)',
    status ENUM(
        'draft',
        'registered',
        'in_transit',
        'received',
        'under_review',
        'approved',
        'returned',
        'forwarded',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'draft',
    registered_by BIGINT UNSIGNED NULL,
    registered_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    qr_code_path VARCHAR(500) NULL COMMENT 'Storage path to QR code image',
    barcode_path VARCHAR(500) NULL COMMENT 'Storage path to barcode image',
    routing_slip_path VARCHAR(500) NULL COMMENT 'PDF routing slip path',
    metadata JSON NULL COMMENT 'Additional document metadata',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT,
    FOREIGN KEY (origin_office_id) REFERENCES offices(id) ON DELETE RESTRICT,
    FOREIGN KEY (current_office_id) REFERENCES offices(id) ON DELETE SET NULL,
    FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_tracking_number (tracking_number),
    INDEX idx_status (status),
    INDEX idx_route (route_id),
    INDEX idx_origin_office (origin_office_id),
    INDEX idx_current_office (current_office_id),
    INDEX idx_procurement_type (procurement_type),
    INDEX idx_registered_at (registered_at),
    INDEX idx_completed_at (completed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Tracking Number Format**: `BAC-{YEAR}-{SEQUENTIAL_NUMBER}` (e.g., `BAC-2024-001234`)

---

### 6. document_attachments

File attachments associated with documents.

```sql
CREATE TABLE document_attachments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL COMMENT 'Storage path',
    file_size BIGINT UNSIGNED NOT NULL COMMENT 'Size in bytes',
    mime_type VARCHAR(100) NOT NULL,
    file_type ENUM('request_letter', 'justification', 'bac_resolution', 'bid_documents', 'other') NOT NULL DEFAULT 'other',
    uploaded_by BIGINT UNSIGNED NULL,
    description TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_document (document_id),
    INDEX idx_file_type (file_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 7. document_movements

Tracks every movement of a document between offices (for timeline and history).

```sql
CREATE TABLE document_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    from_office_id BIGINT UNSIGNED NULL COMMENT 'NULL for initial assignment',
    to_office_id BIGINT UNSIGNED NOT NULL,
    movement_type ENUM('initial', 'forward', 'return', 'reassignment') NOT NULL DEFAULT 'forward',
    action_taken VARCHAR(255) NULL COMMENT 'Action description',
    remarks TEXT NULL,
    moved_by BIGINT UNSIGNED NULL,
    moved_at TIMESTAMP NOT NULL,
    received_at TIMESTAMP NULL COMMENT 'When to_office received it',
    elapsed_time_seconds INT UNSIGNED NULL COMMENT 'Time from previous office',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (from_office_id) REFERENCES offices(id) ON DELETE SET NULL,
    FOREIGN KEY (to_office_id) REFERENCES offices(id) ON DELETE RESTRICT,
    FOREIGN KEY (moved_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_document (document_id),
    INDEX idx_from_office (from_office_id),
    INDEX idx_to_office (to_office_id),
    INDEX idx_moved_at (moved_at),
    INDEX idx_received_at (received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 8. document_logs

Immutable audit trail for all document activities.

```sql
CREATE TABLE document_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL COMMENT 'NULL for public/system actions',
    office_id BIGINT UNSIGNED NULL COMMENT 'Office where action occurred',
    to_office_id BIGINT UNSIGNED NULL COMMENT 'For forward/return actions',
    action_type ENUM(
        'document_registered',
        'document_received',
        'document_reviewed',
        'document_forwarded',
        'document_returned',
        'document_completed',
        'document_status_changed',
        'attachment_uploaded',
        'attachment_deleted',
        'document_viewed',
        'tracking_viewed'
    ) NOT NULL,
    action_description VARCHAR(500) NOT NULL,
    previous_status VARCHAR(50) NULL,
    new_status VARCHAR(50) NULL,
    remarks TEXT NULL,
    ip_address VARCHAR(45) NULL COMMENT 'IPv4 or IPv6',
    user_agent TEXT NULL,
    elapsed_time_seconds INT UNSIGNED NULL COMMENT 'Time spent at office',
    metadata JSON NULL COMMENT 'Additional context',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE SET NULL,
    FOREIGN KEY (to_office_id) REFERENCES offices(id) ON DELETE SET NULL,
    
    INDEX idx_document (document_id),
    INDEX idx_user (user_id),
    INDEX idx_office (office_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    INDEX idx_document_created (document_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Note**: This table has NO `updated_at` or `deleted_at` - logs are immutable.

---

## Indexes Summary

### Performance Indexes

1. **Document Lookups**:
   - `documents.tracking_number` (UNIQUE)
   - `documents.status`
   - `documents.current_office_id`

2. **Routing**:
   - `route_offices.route_id, sequence` (for next office calculation)
   - `document_movements.document_id, moved_at` (for timeline)

3. **Audit**:
   - `document_logs.document_id, created_at` (chronological audit trail)
   - `document_logs.action_type, created_at` (action reports)

4. **Office Isolation**:
   - `users.office_id` (office user lookup)
   - `documents.current_office_id` (office document list)

---

## Data Integrity Constraints

1. **Route Assignment Immutability**: 
   - `documents.route_id` cannot be changed after registration
   - If route is updated, old documents keep original route

2. **Office User Uniqueness**:
   - Only one active `office_user` per office
   - Enforced by unique constraint

3. **Sequence Integrity**:
   - Route offices must have unique sequence within route
   - Sequence gaps allowed (for conditional offices)

4. **Document Status Flow**:
   - Enforced at application level (not DB level)
   - See `DocumentLifecycle.md` for valid transitions

5. **Audit Immutability**:
   - `document_logs` table has no update/delete operations
   - All changes create new log entries

---

## Sample Queries

### Get Next Office for Document

```sql
SELECT o.*
FROM offices o
INNER JOIN route_offices ro ON ro.office_id = o.id
WHERE ro.route_id = (
    SELECT route_id FROM documents WHERE id = ?
)
AND ro.sequence > (
    SELECT ro2.sequence
    FROM route_offices ro2
    INNER JOIN documents d ON d.route_id = ro2.route_id
    WHERE ro2.office_id = (SELECT current_office_id FROM documents WHERE id = ?)
    AND d.id = ?
)
AND ro.is_active = TRUE
ORDER BY ro.sequence ASC
LIMIT 1;
```

### Get Document Timeline

```sql
SELECT 
    dm.*,
    fo.name AS from_office_name,
    to.name AS to_office_name,
    u.name AS moved_by_name
FROM document_movements dm
LEFT JOIN offices fo ON fo.id = dm.from_office_id
LEFT JOIN offices to ON to.id = dm.to_office_id
LEFT JOIN users u ON u.id = dm.moved_by
WHERE dm.document_id = ?
ORDER BY dm.moved_at ASC;
```

### Get Office Performance Metrics

```sql
SELECT 
    o.id,
    o.name,
    COUNT(DISTINCT dm.document_id) AS documents_processed,
    AVG(dm.elapsed_time_seconds / 3600.0) AS avg_processing_hours,
    MIN(dm.elapsed_time_seconds / 3600.0) AS min_processing_hours,
    MAX(dm.elapsed_time_seconds / 3600.0) AS max_processing_hours
FROM offices o
INNER JOIN document_movements dm ON dm.to_office_id = o.id
WHERE dm.moved_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
AND dm.received_at IS NOT NULL
GROUP BY o.id, o.name
ORDER BY avg_processing_hours DESC;
```
