# Design Document

## Overview

The data inconsistency issue stems from different calculation methods and data sources being used across the Transport Dashboard and Vehicles Index pages. The dashboard uses `DashboardService::getVehicleStatusBreakdown()` while the vehicles page calculates metrics client-side from filtered results. This design addresses the root cause by standardizing data calculation, implementing proper caching, and ensuring consistent data flow.

## Architecture

### Current State Analysis

**Dashboard Data Flow:**
1. `TransportOfficer/DashboardController::index()` → `DashboardService::getDashboardData()` → `getVehicleStatusBreakdown()`
2. Uses database aggregation with `Vehicle::select('asset_condition', DB::raw('count(*) as count'))->groupBy('asset_condition')`
3. Maps database conditions to frontend-expected field names

**Vehicles Index Data Flow:**
1. `VehicleController::index()` returns paginated vehicles with stats calculated via scopes
2. Frontend calculates metrics client-side from `vehiclesData.filter()`
3. Uses different condition mapping and calculation logic

**Root Cause:**
- Different data sources (database aggregation vs. client-side filtering)
- Inconsistent condition mapping between backend and frontend
- No shared calculation service
- Cache inconsistencies

## Components and Interfaces

### 1. Centralized Vehicle Metrics Service

**New Service: `VehicleMetricsService`**
```php
class VehicleMetricsService
{
    public function getVehicleMetrics(array $filters = []): array
    public function getVehicleStatusBreakdown(array $filters = []): array
    public function invalidateMetricsCache(): void
    private function calculateMetricsFromQuery(Builder $query): array
    private function normalizeConditionCounts(array $counts): array
}
```

### 2. Standardized Vehicle Query Builder

**Enhanced Vehicle Model Scopes:**
```php
// Standardized condition scopes
public function scopeByCondition(Builder $query, string $condition): Builder
public function scopeWithFilters(Builder $query, array $filters): Builder

// Metrics calculation scopes
public function scopeGetMetrics(Builder $query): array
public function scopeGetStatusBreakdown(Builder $query): array
```

### 3. Consistent API Endpoints

**New Controller Methods:**
```php
// VehicleController
public function getMetrics(Request $request): JsonResponse

// TransportOfficer/DashboardController  
public function getVehicleMetrics(Request $request): JsonResponse
```

### 4. Frontend Data Standardization

**Shared TypeScript Interfaces:**
```typescript
interface VehicleMetrics {
  total: number;
  serviceable: number;
  unserviceable: number;
  maintenance: number;
  marked_for_disposal: number;
  unknown: number;
}

interface VehicleFilters {
  search?: string;
  condition?: string;
  pool_id?: string;
  project_id?: string;
}
```

## Data Models

### Vehicle Condition Mapping

**Database Values → Frontend Display:**
- `SERVICEABLE` → `serviceable`
- `UNSERVICEABLE` → `unserviceable` (also mapped to `maintenance` for backward compatibility)
- `MARKED FOR DISPOSAL` → `marked_for_disposal`
- `UNKNOWN` → `unknown`

### Metrics Data Structure

```php
[
    'total' => int,
    'serviceable' => int,
    'unserviceable' => int,
    'maintenance' => int, // Alias for unserviceable
    'marked_for_disposal' => int,
    'unknown' => int,
    'filters_applied' => array,
    'last_updated' => string,
    'cache_key' => string
]
```

## Error Handling

### Data Validation
- Validate that sum of condition counts equals total vehicles
- Log discrepancies with detailed context
- Provide fallback values when calculations fail

### Cache Management
- Implement cache invalidation on vehicle updates
- Use consistent cache keys across services
- Handle cache failures gracefully

### Logging Strategy
```php
// Log calculation details for debugging
Log::info('Vehicle metrics calculated', [
    'total_vehicles' => $total,
    'breakdown' => $breakdown,
    'filters' => $filters,
    'cache_key' => $cacheKey,
    'calculation_time_ms' => $calculationTime
]);

// Log discrepancies
Log::warning('Vehicle metrics discrepancy detected', [
    'calculated_total' => $calculatedTotal,
    'actual_total' => $actualTotal,
    'breakdown' => $breakdown
]);
```

## Testing Strategy

### Unit Tests
- `VehicleMetricsService` calculation accuracy
- Vehicle model scope correctness
- Condition mapping validation
- Cache behavior verification

### Integration Tests
- Dashboard and vehicles page metric consistency
- API endpoint response validation
- Database query optimization verification
- Cache invalidation workflows

### End-to-End Tests
- Cross-page navigation metric consistency
- Filter application accuracy
- Real-time updates verification
- Error handling scenarios

### Performance Tests
- Metrics calculation performance with large datasets
- Cache effectiveness measurement
- Database query optimization validation
- Memory usage monitoring

## Implementation Phases

### Phase 1: Service Layer Standardization
- Create `VehicleMetricsService`
- Implement standardized calculation methods
- Add comprehensive logging and error handling

### Phase 2: Backend Integration
- Update `DashboardService` to use new service
- Modify `VehicleController` to use consistent calculations
- Implement proper cache management

### Phase 3: Frontend Consistency
- Update dashboard to use backend metrics
- Modify vehicles page to use API endpoints
- Standardize condition mapping across components

### Phase 4: Validation and Monitoring
- Add metric validation checks
- Implement discrepancy detection
- Create monitoring dashboards for data consistency

## Cache Strategy

### Cache Keys
```php
"vehicle_metrics_" . md5(serialize($filters))
"vehicle_status_breakdown_" . md5(serialize($filters))
"vehicle_total_count"
```

### Cache Duration
- Metrics: 5 minutes (300 seconds)
- Status breakdown: 5 minutes (300 seconds)
- Total count: 10 minutes (600 seconds)

### Cache Invalidation Triggers
- Vehicle creation/update/deletion
- Condition changes
- Assignment changes
- Manual cache clear operations

## Security Considerations

### Data Access Control
- Ensure metrics respect user permissions
- Filter data based on user role and access level
- Validate filter parameters to prevent injection

### API Security
- Rate limiting on metrics endpoints
- Input validation and sanitization
- Proper authentication and authorization

## Monitoring and Alerting

### Metrics to Monitor
- Calculation time for vehicle metrics
- Cache hit/miss ratios
- Data discrepancy frequency
- API response times

### Alerting Thresholds
- Calculation time > 2 seconds
- Cache miss ratio > 30%
- Data discrepancies detected
- API response time > 1 second