# BAC Document Tracking System - API Specification

## Base URL

**Production**: `https://bactracking.gov.ph/api`
**Development**: `http://localhost:8000/api`

## Authentication

- **Method**: Session-based (Laravel Fortify)
- **Public Endpoints**: No authentication required
- **Authenticated Endpoints**: Requires `Authorization: Bearer {token}` or session cookie

## Response Format

All JSON responses follow this structure:

```json
{
  "success": true,
  "data": { ... },
  "message": "Operation successful",
  "meta": {
    "timestamp": "2024-01-15T10:30:00Z"
  }
}
```

Error responses:

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "errors": {
      "field": ["Error message"]
    }
  },
  "meta": {
    "timestamp": "2024-01-15T10:30:00Z"
  }
}
```

---

## Public Endpoints

### 1. Track Document (Public)

Track a document's status without authentication.

**Endpoint**: `GET /api/public/track/{tracking_number}`

**Parameters**:
- `tracking_number` (path, required): Document tracking number (e.g., `BAC-2024-001234`)

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "tracking_number": "BAC-2024-001234",
    "title": "Procurement of Office Equipment",
    "status": "under_review",
    "current_office": {
      "id": 1,
      "name": "BAC Secretariat",
      "acronym": "BAC-SEC"
    },
    "timeline": [
      {
        "office": "Budget Office",
        "status": "completed",
        "date": "2024-01-10T09:00:00Z",
        "duration_hours": 24
      },
      {
        "office": "BAC Secretariat",
        "status": "under_review",
        "date": "2024-01-11T09:00:00Z",
        "duration_hours": null
      }
    ],
    "registered_at": "2024-01-09T08:00:00Z",
    "last_updated": "2024-01-11T14:30:00Z"
  }
}
```

**Error Responses**:
- `404`: Document not found
- `429`: Too many requests (rate limited)

**Rate Limit**: 10 requests per minute per IP

---

## Document Management

### 2. List Documents

Get documents for the authenticated user's office.

**Endpoint**: `GET /api/documents`

**Query Parameters**:
- `status` (optional): Filter by status
- `page` (optional): Page number (default: 1)
- `per_page` (optional): Items per page (default: 15)
- `search` (optional): Search in title/tracking number

**Headers**:
```
Authorization: Bearer {token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "documents": [
      {
        "id": 1,
        "tracking_number": "BAC-2024-001234",
        "title": "Procurement of Office Equipment",
        "status": "under_review",
        "procurement_type": "competitive_bidding",
        "amount": 500000.00,
        "current_office": {
          "id": 1,
          "name": "BAC Secretariat"
        },
        "registered_at": "2024-01-09T08:00:00Z"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 5,
      "per_page": 15,
      "total": 73
    }
  }
}
```

**Permissions**:
- `super_admin`: Can view all documents
- `office_user`: Can only view documents assigned to their office

---

### 3. Register Document

Register a new procurement document.

**Endpoint**: `POST /api/documents`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "title": "Procurement of Office Equipment",
  "description": "Purchase of 50 desktop computers",
  "procurement_type": "competitive_bidding",
  "amount": 500000.00,
  "route_id": 1,
  "attachments": [
    {
      "file_name": "request_letter.pdf",
      "file_type": "request_letter"
    }
  ]
}
```

**Response** (201 Created):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "tracking_number": "BAC-2024-001234",
    "title": "Procurement of Office Equipment",
    "status": "registered",
    "qr_code_url": "/storage/qrcodes/BAC-2024-001234.png",
    "barcode_url": "/storage/barcodes/BAC-2024-001234.png",
    "routing_slip_url": "/storage/routing-slips/BAC-2024-001234.pdf",
    "registered_at": "2024-01-09T08:00:00Z"
  },
  "message": "Document registered successfully"
}
```

**Validation Rules**:
- `title`: Required, max 500 characters
- `procurement_type`: Required, must be valid enum
- `amount`: Required, numeric, min: 0
- `route_id`: Required, must exist and be active

---

### 4. Get Document Details

Get detailed information about a document.

**Endpoint**: `GET /api/documents/{id}`

**Headers**:
```
Authorization: Bearer {token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "tracking_number": "BAC-2024-001234",
    "title": "Procurement of Office Equipment",
    "description": "Purchase of 50 desktop computers",
    "procurement_type": "competitive_bidding",
    "amount": 500000.00,
    "status": "under_review",
    "route": {
      "id": 1,
      "name": "Standard Procurement Route",
      "offices": [
        {
          "sequence": 1,
          "office": {
            "id": 2,
            "name": "Budget Office",
            "acronym": "BUD-OFF"
          },
          "status": "completed"
        },
        {
          "sequence": 2,
          "office": {
            "id": 1,
            "name": "BAC Secretariat",
            "acronym": "BAC-SEC"
          },
          "status": "current"
        }
      ]
    },
    "current_office": {
      "id": 1,
      "name": "BAC Secretariat",
      "acronym": "BAC-SEC"
    },
    "origin_office": {
      "id": 3,
      "name": "Procurement Office",
      "acronym": "PROC-OFF"
    },
    "attachments": [
      {
        "id": 1,
        "file_name": "request_letter.pdf",
        "original_name": "Request Letter.pdf",
        "file_size": 245678,
        "file_type": "request_letter",
        "download_url": "/api/documents/1/attachments/1/download"
      }
    ],
    "movements": [
      {
        "id": 1,
        "from_office": null,
        "to_office": {
          "id": 2,
          "name": "Budget Office"
        },
        "movement_type": "initial",
        "moved_at": "2024-01-09T08:00:00Z",
        "received_at": "2024-01-09T08:15:00Z",
        "elapsed_time_hours": 0.25
      }
    ],
    "registered_at": "2024-01-09T08:00:00Z",
    "registered_by": {
      "id": 5,
      "name": "John Doe"
    }
  }
}
```

---

### 5. Upload Attachment

Upload a file attachment to a document.

**Endpoint**: `POST /api/documents/{id}/attachments`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: multipart/form-data
```

**Request Body** (multipart/form-data):
- `file`: File (required)
- `file_type`: Enum (required)
- `description`: String (optional)

**Response** (201 Created):
```json
{
  "success": true,
  "data": {
    "id": 2,
    "file_name": "justification.pdf",
    "original_name": "Justification Document.pdf",
    "file_size": 456789,
    "file_type": "justification",
    "download_url": "/api/documents/1/attachments/2/download"
  },
  "message": "Attachment uploaded successfully"
}
```

**File Restrictions**:
- Max file size: 50MB
- Allowed types: PDF, DOC, DOCX, XLS, XLSX, PNG, JPG, JPEG
- Virus scanning recommended

---

## Document Actions

### 6. Receive Document

Mark a document as received by the current office.

**Endpoint**: `POST /api/documents/{id}/receive`

**Headers**:
```
Authorization: Bearer {token}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "received",
    "received_at": "2024-01-11T09:00:00Z",
    "current_office": {
      "id": 1,
      "name": "BAC Secretariat"
    }
  },
  "message": "Document received successfully"
}
```

**Business Logic**:
- Document must be in `in_transit` status
- Document must be assigned to user's office
- Updates status to `received`
- Creates `document_movements` entry
- Creates `document_logs` entry
- Calculates elapsed time from previous office

---

### 7. Take Action on Document

Record an action taken on a document (review, approve, etc.).

**Endpoint**: `POST /api/documents/{id}/action`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "action_type": "approved",
  "remarks": "Document reviewed and approved. All requirements met.",
  "next_action": "forward"
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "approved",
    "last_action": {
      "action_type": "approved",
      "remarks": "Document reviewed and approved. All requirements met.",
      "action_date": "2024-01-11T14:30:00Z"
    }
  },
  "message": "Action recorded successfully"
}
```

**Valid Actions**:
- `reviewed`: Document reviewed
- `approved`: Document approved
- `returned`: Document returned for correction
- `on_hold`: Document put on hold

---

### 8. Forward Document

Forward a document to the next office in the route.

**Endpoint**: `POST /api/documents/{id}/forward`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "remarks": "Forwarded to next office in route"
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "in_transit",
    "current_office": {
      "id": 3,
      "name": "Legal Office",
      "acronym": "LEG-OFF"
    },
    "next_office": {
      "id": 4,
      "name": "Head of Agency",
      "acronym": "HEAD"
    },
    "forwarded_at": "2024-01-11T15:00:00Z"
  },
  "message": "Document forwarded successfully"
}
```

**Business Logic**:
- Document must be in `approved` status
- Calculates next office from route
- If last office, sets status to `completed`
- Creates movement entry
- Creates log entry
- If no next office, returns error

---

### 9. Return Document

Return a document to the previous office.

**Endpoint**: `POST /api/documents/{id}/return`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "return_reason": "Incomplete documentation. Missing budget approval.",
  "remarks": "Please provide complete budget approval before resubmission."
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "returned",
    "current_office": {
      "id": 2,
      "name": "Budget Office",
      "acronym": "BUD-OFF"
    },
    "return_reason": "Incomplete documentation. Missing budget approval.",
    "returned_at": "2024-01-11T16:00:00Z"
  },
  "message": "Document returned successfully"
}
```

**Business Logic**:
- Document must be in `received` or `under_review` status
- Returns to previous office in route
- Updates status to `returned`
- Creates movement entry (backward)
- Creates log entry

---

## Route Management (Admin Only)

### 10. List Routes

Get all routes (admin only).

**Endpoint**: `GET /api/routes`

**Query Parameters**:
- `is_active` (optional): Filter by active status
- `procurement_type` (optional): Filter by procurement type

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "routes": [
      {
        "id": 1,
        "code": "STD-PROC-001",
        "name": "Standard Procurement Route",
        "procurement_type": "competitive_bidding",
        "min_amount": 500000.00,
        "max_amount": null,
        "is_active": true,
        "office_count": 4,
        "created_at": "2024-01-01T00:00:00Z"
      }
    ]
  }
}
```

---

### 11. Create Route

Create a new document route.

**Endpoint**: `POST /api/routes`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "code": "SV-PROC-002",
  "name": "Small Value Procurement Route v2",
  "description": "Updated route for small value procurement",
  "procurement_type": "small_value",
  "min_amount": 50000.00,
  "max_amount": 500000.00,
  "offices": [
    {
      "office_id": 2,
      "sequence": 1,
      "is_required": true,
      "estimated_days": 2
    },
    {
      "office_id": 1,
      "sequence": 2,
      "is_required": true,
      "estimated_days": 3
    }
  ]
}
```

**Response** (201 Created):
```json
{
  "success": true,
  "data": {
    "id": 2,
    "code": "SV-PROC-002",
    "name": "Small Value Procurement Route v2",
    "offices": [
      {
        "sequence": 1,
        "office": {
          "id": 2,
          "name": "Budget Office"
        }
      },
      {
        "sequence": 2,
        "office": {
          "id": 1,
          "name": "BAC Secretariat"
        }
      }
    ]
  },
  "message": "Route created successfully"
}
```

**Permissions**: `super_admin` only

---

### 12. Update Route

Update an existing route (creates new version).

**Endpoint**: `PUT /api/routes/{id}`

**Note**: Route updates don't affect existing documents. Only new documents use the updated route.

**Request Body**: Same as Create Route

**Response**: Same as Create Route

---

## Audit & Reports

### 13. Get Document Audit Trail

Get complete audit trail for a document.

**Endpoint**: `GET /api/audit/documents/{id}`

**Query Parameters**:
- `action_type` (optional): Filter by action type
- `date_from` (optional): Filter from date
- `date_to` (optional): Filter to date

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "document": {
      "id": 1,
      "tracking_number": "BAC-2024-001234"
    },
    "logs": [
      {
        "id": 1,
        "action_type": "document_registered",
        "action_description": "Document registered",
        "user": {
          "id": 5,
          "name": "John Doe",
          "office": "Procurement Office"
        },
        "office": {
          "id": 3,
          "name": "Procurement Office"
        },
        "previous_status": null,
        "new_status": "registered",
        "remarks": null,
        "created_at": "2024-01-09T08:00:00Z",
        "ip_address": "192.168.1.100"
      },
      {
        "id": 2,
        "action_type": "document_received",
        "action_description": "Document received by Budget Office",
        "user": {
          "id": 6,
          "name": "Jane Smith",
          "office": "Budget Office"
        },
        "office": {
          "id": 2,
          "name": "Budget Office"
        },
        "elapsed_time_seconds": 900,
        "created_at": "2024-01-09T08:15:00Z"
      }
    ],
    "summary": {
      "total_logs": 15,
      "total_duration_hours": 72,
      "offices_visited": 4
    }
  }
}
```

**Permissions**: 
- `super_admin`: Can view all audit trails
- `office_user`: Can view audit trails for documents in their office

---

### 14. Office Performance Report

Get performance metrics for offices.

**Endpoint**: `GET /api/reports/performance`

**Query Parameters**:
- `office_id` (optional): Filter by office
- `date_from` (optional): Start date (default: 30 days ago)
- `date_to` (optional): End date (default: now)

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "period": {
      "from": "2023-12-15T00:00:00Z",
      "to": "2024-01-15T00:00:00Z"
    },
    "offices": [
      {
        "office": {
          "id": 1,
          "name": "BAC Secretariat",
          "acronym": "BAC-SEC"
        },
        "metrics": {
          "documents_processed": 45,
          "avg_processing_hours": 48.5,
          "min_processing_hours": 2.0,
          "max_processing_hours": 120.0,
          "on_time_rate": 0.87,
          "return_rate": 0.13
        }
      }
    ],
    "summary": {
      "total_documents": 180,
      "avg_processing_hours": 36.2
    }
  }
}
```

**Permissions**: `super_admin` only

---

## Error Codes

| Code | HTTP Status | Description |
|------|-------------|-------------|
| `VALIDATION_ERROR` | 422 | Request validation failed |
| `UNAUTHORIZED` | 401 | Authentication required |
| `FORBIDDEN` | 403 | Insufficient permissions |
| `NOT_FOUND` | 404 | Resource not found |
| `ROUTE_NOT_FOUND` | 404 | Route or next office not found |
| `INVALID_STATUS` | 400 | Invalid document status for action |
| `FILE_TOO_LARGE` | 413 | File size exceeds limit |
| `RATE_LIMIT_EXCEEDED` | 429 | Too many requests |
| `SERVER_ERROR` | 500 | Internal server error |

---

## Rate Limiting

- **Public Endpoints**: 10 requests/minute per IP
- **Authenticated Endpoints**: 60 requests/minute per user
- **File Uploads**: 5 requests/minute per user

---

## Versioning

Current API version: `v1`

Future versions will be specified in URL: `/api/v2/...`

---

## Webhooks (Future Enhancement)

Webhooks will be available for:
- Document status changes
- Document completion
- Document return

Configure webhooks via admin panel.
