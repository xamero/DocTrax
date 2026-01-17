# BAC Document Tracking System - Routing Logic Design

## Overview

The routing system is **dynamic and route-driven**, avoiding hard-coded office logic. Routes define sequences of offices, and documents are assigned routes at registration. This design allows for flexible workflow changes without affecting existing documents.

## Core Concepts

### 1. Route Assignment

Routes are assigned to documents **at registration** and are **immutable** for audit trail purposes. If a route is modified later:

- Existing documents keep their original route (for historical integrity)
- New documents use the updated route
- Route versioning tracks changes over time

### 2. Office Sequence

Each office in a route has a `sequence` number indicating its order:

```
Route: Standard Procurement
┌─────────┬──────────────┬──────────┐
│Sequence │ Office       │ Required │
├─────────┼──────────────┼──────────┤
│    1    │ Budget Office│   Yes    │
│    2    │ BAC Secretariat│  Yes    │
│    3    │ Legal Office │   No     │
│    4    │ Head of Agency│  Yes    │
└─────────┴──────────────┴──────────┘
```

### 3. Next Office Calculation

**Algorithm**:

```php
function getNextOffice(Document $document): ?Office
{
    // 1. Get document's assigned route
    $route = $document->route;
    
    // 2. Get current office position in route
    $currentRouteOffice = $route->offices()
        ->where('office_id', $document->current_office_id)
        ->first();
    
    if (!$currentRouteOffice) {
        // Document not in expected state
        return null;
    }
    
    $currentSequence = $currentRouteOffice->sequence;
    
    // 3. Find next office with sequence > current
    $nextRouteOffice = $route->offices()
        ->where('sequence', '>', $currentSequence)
        ->where('is_active', true)
        ->orderBy('sequence')
        ->first();
    
    // 4. If none, document is COMPLETED
    if (!$nextRouteOffice) {
        return null; // Document completed
    }
    
    // 5. If conditional office, check conditions
    if ($nextRouteOffice->is_conditional) {
        if (!checkCondition($document, $nextRouteOffice)) {
            // Skip this office, try next
            return getNextOfficeAfter($document, $nextRouteOffice->sequence);
        }
    }
    
    return $nextRouteOffice->office;
}
```

### 4. Previous Office Calculation

**Algorithm**:

```php
function getPreviousOffice(Document $document): ?Office
{
    $route = $document->route;
    
    $currentRouteOffice = $route->offices()
        ->where('office_id', $document->current_office_id)
        ->first();
    
    if (!$currentRouteOffice) {
        return null;
    }
    
    $currentSequence = $currentRouteOffice->sequence;
    
    // Find previous office with sequence < current
    $prevRouteOffice = $route->offices()
        ->where('sequence', '<', $currentSequence)
        ->where('is_active', true)
        ->orderByDesc('sequence')
        ->first();
    
    return $prevRouteOffice?->office;
}
```

## Document Lifecycle Routing

### Forward Flow

```
Document Registration
    │
    ▼
Assign Route (immutable)
    │
    ▼
Assign First Office in Route
    │
    ├── Status: IN_TRANSIT
    ├── Create Movement (initial)
    └── Create Log Entry
    │
    ▼
Office Receives Document
    │
    ├── Status: RECEIVED
    ├── Update Movement (received_at)
    ├── Calculate Elapsed Time
    └── Create Log Entry
    │
    ▼
Office Reviews Document
    │
    ├── Status: UNDER_REVIEW
    └── Create Log Entry
    │
    ├── Action: APPROVE
    │       │
    │       ▼
    │   Calculate Next Office
    │       │
    │       ├── Next Office Exists?
    │       │   ├── YES: Forward to Next Office
    │       │   │   ├── Status: FORWARDED
    │       │   │   ├── Update current_office_id
    │       │   │   ├── Create Movement (forward)
    │       │   │   └── Create Log Entry
    │       │   │
    │       │   └── NO: Complete Document
    │       │       ├── Status: COMPLETED
    │       │       ├── Set completed_at
    │       │       └── Create Log Entry
    │       │
    │       └── Loop back to "Office Receives"
    │
    └── Action: RETURN
            │
            ▼
        Calculate Previous Office
            │
            ├── Previous Office Exists?
            │   ├── YES: Return to Previous Office
            │   │   ├── Status: RETURNED
            │   │   ├── Update current_office_id
            │   │   ├── Create Movement (return)
            │   │   └── Create Log Entry
            │   │
            │   └── NO: Error (cannot return from first office)
            │
            └── Loop back to "Office Receives"
```

## Implementation Details

### Status Transitions

**Valid State Transitions**:

```php
const STATUS_TRANSITIONS = [
    'draft' => ['registered'],
    'registered' => ['in_transit'],
    'in_transit' => ['received'],
    'received' => ['under_review', 'returned'],
    'under_review' => ['approved', 'returned'],
    'approved' => ['forwarded', 'returned'],
    'forwarded' => ['in_transit', 'completed'],
    'returned' => ['received'],
    'completed' => [], // Terminal state
    'cancelled' => [], // Terminal state
];
```

### Conditional Routing

Some offices may be conditional based on document attributes:

```php
function checkCondition(Document $document, RouteOffice $routeOffice): bool
{
    $condition = json_decode($routeOffice->condition_logic, true);
    
    if (!$condition) {
        return true; // No condition, always route
    }
    
    switch ($condition['type']) {
        case 'amount_threshold':
            return $document->amount >= $condition['min_amount'];
            
        case 'procurement_type':
            return in_array($document->procurement_type, $condition['types']);
            
        case 'custom':
            // Custom logic based on document metadata
            return evaluateCustomCondition($document, $condition);
            
        default:
            return true;
    }
}
```

**Example Conditional Route Office**:

```json
{
  "sequence": 3,
  "office_id": 5,
  "is_required": false,
  "is_conditional": true,
  "condition_logic": {
    "type": "amount_threshold",
    "min_amount": 1000000.00
  }
}
```

This office is only visited if document amount ≥ PHP 1,000,000.

## Route Management (Admin)

### Creating a Route

1. Define route metadata (code, name, procurement type, amount range)
2. Add offices in sequence order
3. Set required/conditional flags
4. Set estimated processing days

### Updating a Route

- **Versioning**: Creates new version (existing documents unaffected)
- **Deactivation**: Sets `is_active = false` (prevents new assignments)
- **Office Reordering**: Changes sequence for new documents only

### Route Validation

Before saving a route:

1. ✅ At least one office required
2. ✅ Sequence numbers must be unique within route
3. ✅ Sequence numbers should start at 1 and be consecutive (gaps allowed for conditional)
4. ✅ No circular dependencies
5. ✅ First office must be `is_required = true`

## Edge Cases

### 1. Document at First Office - Return Requested

**Handling**: 
- Cannot return from first office
- Option: Cancel document or add correction notes

### 2. Document at Last Office - Forward Requested

**Handling**:
- Status changes to `completed`
- `completed_at` timestamp set
- No next office exists

### 3. Route Modified During Document Processing

**Handling**:
- Document keeps original route
- Historical integrity maintained
- New version of route used for new documents

### 4. Office Deactivated During Document Processing

**Handling**:
- Document at deactivated office: Continue processing
- Office in route but not reached: Skip (if conditional) or error (if required)

### 5. Conditional Office - Condition Not Met

**Handling**:
- Skip conditional office
- Continue to next office in sequence
- Log skipped office for audit trail

## Performance Considerations

### Caching

- Cache route-office mappings (redis/memcached)
- Cache next office calculations for active documents
- Invalidate on route updates

### Database Optimization

- Index on `route_offices(route_id, sequence)` for fast lookups
- Index on `documents(current_office_id, status)` for office dashboards
- Use eager loading for route and office relationships

### Query Optimization

```php
// Efficient next office query
$nextOffice = RouteOffice::where('route_id', $document->route_id)
    ->where('sequence', '>', $currentSequence)
    ->where('is_active', true)
    ->with('office') // Eager load
    ->orderBy('sequence')
    ->first();
```

## Testing Scenarios

### Unit Tests

1. Next office calculation (normal flow)
2. Next office calculation (last office)
3. Previous office calculation (normal flow)
4. Previous office calculation (first office)
5. Conditional routing (condition met)
6. Conditional routing (condition not met)
7. Route validation

### Integration Tests

1. Full document lifecycle (registration → completion)
2. Document return flow
3. Route modification (existing documents unaffected)
4. Office deactivation handling
5. Multiple documents on same route

## Future Enhancements

1. **Parallel Routing**: Document visits multiple offices simultaneously
2. **Dynamic Routes**: Route changes based on document progression
3. **Escalation Routes**: Automatic routing to higher authority after delay
4. **Workflow Automation**: Auto-forward based on conditions
5. **Route Templates**: Predefined route templates for common scenarios
