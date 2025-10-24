# Requirements Document

## Introduction

This feature addresses a critical data inconsistency issue between the Transport Officer Dashboard and the Vehicles Index page. Currently, the main dashboard shows "Unserviceable: 12" while the vehicles page shows "Unserviceable: 4", and when filtering by UNSERVICEABLE condition, it shows "Total Vehicles: 12, Serviceable: 0, Maintenance: 0, Unserviceable: 12". This inconsistency undermines user trust and creates confusion in fleet management operations.

## Requirements

### Requirement 1

**User Story:** As a transport officer, I want consistent vehicle metrics across all dashboard views, so that I can make accurate fleet management decisions.

#### Acceptance Criteria

1. WHEN I view the main transport dashboard THEN the vehicle status metrics SHALL match the metrics shown on the vehicles index page
2. WHEN I filter vehicles by condition on the vehicles page THEN the filtered results SHALL match the corresponding metric on the dashboard
3. WHEN I refresh either page THEN both pages SHALL show identical counts for each vehicle condition category

### Requirement 2

**User Story:** As a transport officer, I want to understand the source of vehicle status data, so that I can trust the accuracy of the metrics.

#### Acceptance Criteria

1. WHEN the system calculates vehicle metrics THEN it SHALL use the same data source and calculation logic across all pages
2. WHEN there are data discrepancies THEN the system SHALL log detailed information for debugging
3. WHEN vehicle conditions are updated THEN all related metrics SHALL be updated consistently

### Requirement 3

**User Story:** As a transport officer, I want real-time accuracy in vehicle status reporting, so that I can respond quickly to fleet issues.

#### Acceptance Criteria

1. WHEN a vehicle's condition changes THEN all dashboard metrics SHALL reflect the change immediately
2. WHEN I navigate between dashboard and vehicles pages THEN the metrics SHALL remain consistent
3. WHEN the system encounters data calculation errors THEN it SHALL provide fallback values and error logging

### Requirement 4

**User Story:** As a system administrator, I want to audit vehicle status data calculations, so that I can identify and resolve data integrity issues.

#### Acceptance Criteria

1. WHEN vehicle metrics are calculated THEN the system SHALL log the calculation process and results
2. WHEN data inconsistencies are detected THEN the system SHALL generate audit alerts
3. WHEN debugging data issues THEN I SHALL have access to detailed calculation logs and data sources