# Implementation Plan

- [x] 1. Create centralized vehicle metrics service
  - Create `VehicleMetricsService` class with standardized calculation methods
  - Implement consistent vehicle condition mapping and aggregation logic
  - Add comprehensive logging and error handling for debugging data discrepancies
  - _Requirements: 1.1, 2.1, 2.2, 4.1_

- [x] 2. Enhance Vehicle model with standardized scopes
  - Add `scopeWithFilters` method to handle consistent filtering across pages
  - Implement `scopeGetMetrics` and `scopeGetStatusBreakdown` for standardized calculations
  - Update existing scopes to ensure consistency with new service
  - _Requirements: 1.1, 2.1_

- [x] 3. Update DashboardService to use centralized metrics
  - Modify `getVehicleStatusBreakdown` method to use `VehicleMetricsService`
  - Ensure consistent cache key generation and invalidation
  - Add validation to detect and log metric discrepancies
  - _Requirements: 1.1, 2.2, 4.2_

- [x] 4. Modify VehicleController to use consistent calculations
  - Update `index` method to use `VehicleMetricsService` for stats calculation
  - Ensure filtered results match the same calculation logic as dashboard
  - Add API endpoint for real-time metrics retrieval
  - _Requirements: 1.2, 3.1_

- [x] 5. Implement proper cache management
  - Add cache invalidation triggers on vehicle condition changes
  - Implement consistent cache keys across all metric calculations
  - Add cache failure handling with fallback calculations
  - _Requirements: 2.2, 3.1_

- [x] 6. Update frontend components for consistency
  - Modify Transport Dashboard to use backend-calculated metrics instead of client-side
  - Update Vehicles Index page to use API endpoints for real-time metrics
  - Ensure consistent condition mapping between frontend and backend
  - _Requirements: 1.1, 1.3, 3.2_

- [ ] 7. Add comprehensive testing for data consistency
  - Write unit tests for `VehicleMetricsService` calculation accuracy
  - Create integration tests to verify cross-page metric consistency
  - Add end-to-end tests for filter application and navigation scenarios
  - _Requirements: 1.1, 1.2, 1.3_

- [ ] 8. Implement monitoring and alerting
  - Add metric calculation performance monitoring
  - Create discrepancy detection and alerting system
  - Implement audit logging for data integrity tracking
  - _Requirements: 4.1, 4.2, 4.3_