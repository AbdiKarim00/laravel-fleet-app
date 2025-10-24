# Service Provider Management System - Technical Specification

## Database Schema Design

### Core Tables

#### 1. service_providers
```sql
- id (primary key)
- business_name (string, required)
- business_registration_number (string, unique)
- tax_identification_number (string)
- contact_person_name (string, required)
- contact_person_title (string)
- primary_phone (string, required)
- secondary_phone (string, nullable)
- email (string, required)
- website (string, nullable)
- physical_address (text, required)
- postal_address (text, nullable)
- service_areas (json) // Array of locations they serve
- business_hours (json) // Operating hours
- emergency_contact_available (boolean, default false)
- emergency_phone (string, nullable)
- status (enum: pending, approved, suspended, terminated)
- risk_rating (enum: low, medium, high, critical)
- approval_date (timestamp, nullable)
- approved_by (foreign key to users)
- created_by (foreign key to users)
- created_at, updated_at
```

#### 2. service_provider_capabilities
```sql
- id (primary key)
- service_provider_id (foreign key)
- maintenance_type (enum: oil_change, brake_service, engine_repair, etc.)
- capability_level (enum: basic, intermediate, advanced, specialist)
- certification_required (boolean)
- hourly_rate (decimal, nullable)
- flat_rate (decimal, nullable)
- is_active (boolean, default true)
- created_at, updated_at
```

#### 3. service_provider_documents
```sql
- id (primary key)
- service_provider_id (foreign key)
- document_type (enum: business_license, insurance_certificate, tax_certificate, certification, contract)
- document_name (string)
- file_path (string)
- file_size (integer)
- mime_type (string)
- expiry_date (date, nullable)
- is_verified (boolean, default false)
- verified_by (foreign key to users, nullable)
- verified_at (timestamp, nullable)
- uploaded_by (foreign key to users)
- created_at, updated_at
```

#### 4. service_provider_contracts
```sql
- id (primary key)
- service_provider_id (foreign key)
- contract_number (string, unique)
- contract_type (enum: service_agreement, framework_contract, one_time)
- start_date (date, required)
- end_date (date, required)
- auto_renewal (boolean, default false)
- renewal_period_months (integer, nullable)
- payment_terms (string) // e.g., "Net 30 days"
- service_level_agreement (json) // SLA terms
- pricing_structure (json) // Pricing details
- contract_value (decimal, nullable)
- status (enum: draft, active, expired, terminated)
- created_by (foreign key to users)
- approved_by (foreign key to users, nullable)
- created_at, updated_at
```

#### 5. service_provider_work_orders
```sql
- id (primary key)
- service_provider_id (foreign key)
- maintenance_id (foreign key)
- work_order_number (string, unique)
- priority (enum: low, medium, high, urgent, emergency)
- requested_date (date)
- expected_completion_date (date)
- actual_completion_date (date, nullable)
- estimated_cost (decimal)
- quoted_cost (decimal, nullable)
- actual_cost (decimal, nullable)
- work_description (text)
- special_instructions (text, nullable)
- status (enum: draft, sent, accepted, rejected, in_progress, completed, cancelled)
- rejection_reason (text, nullable)
- assigned_by (foreign key to users)
- accepted_at (timestamp, nullable)
- completed_at (timestamp, nullable)
- created_at, updated_at
```

#### 6. service_provider_evaluations
```sql
- id (primary key)
- service_provider_id (foreign key)
- maintenance_id (foreign key, nullable) // Specific job evaluation
- evaluation_period_start (date)
- evaluation_period_end (date)
- overall_rating (integer, 1-5)
- quality_rating (integer, 1-5)
- timeliness_rating (integer, 1-5)
- communication_rating (integer, 1-5)
- cost_effectiveness_rating (integer, 1-5)
- would_recommend (boolean)
- strengths (text, nullable)
- areas_for_improvement (text, nullable)
- additional_comments (text, nullable)
- evaluated_by (foreign key to users)
- created_at, updated_at
```

#### 7. service_provider_performance_metrics
```sql
- id (primary key)
- service_provider_id (foreign key)
- metric_period (enum: monthly, quarterly, yearly)
- period_start (date)
- period_end (date)
- total_jobs_assigned (integer, default 0)
- total_jobs_completed (integer, default 0)
- total_jobs_cancelled (integer, default 0)
- average_completion_time_days (decimal, nullable)
- average_cost_variance_percentage (decimal, nullable)
- average_quality_rating (decimal, nullable)
- on_time_completion_rate (decimal, nullable)
- customer_satisfaction_score (decimal, nullable)
- repeat_work_rate (decimal, nullable) // Jobs requiring rework
- calculated_at (timestamp)
- created_at, updated_at
```

## API Endpoints Structure

### Provider Management
```
GET    /transport/maintenance/providers              # List all providers
POST   /transport/maintenance/providers              # Create new provider
GET    /transport/maintenance/providers/{id}         # View provider details
PUT    /transport/maintenance/providers/{id}         # Update provider
DELETE /transport/maintenance/providers/{id}         # Deactivate provider

# Provider Status Management
POST   /transport/maintenance/providers/{id}/approve    # Approve provider
POST   /transport/maintenance/providers/{id}/suspend    # Suspend provider
POST   /transport/maintenance/providers/{id}/terminate  # Terminate provider

# Document Management
GET    /transport/maintenance/providers/{id}/documents           # List documents
POST   /transport/maintenance/providers/{id}/documents           # Upload document
GET    /transport/maintenance/providers/{id}/documents/{doc_id}  # Download document
DELETE /transport/maintenance/providers/{id}/documents/{doc_id}  # Delete document
POST   /transport/maintenance/providers/{id}/documents/{doc_id}/verify # Verify document

# Work Order Management
GET    /transport/maintenance/providers/{id}/work-orders         # List work orders
POST   /transport/maintenance/providers/{id}/work-orders         # Create work order
PUT    /transport/maintenance/providers/{id}/work-orders/{wo_id} # Update work order
POST   /transport/maintenance/providers/{id}/work-orders/{wo_id}/accept   # Accept work order
POST   /transport/maintenance/providers/{id}/work-orders/{wo_id}/reject   # Reject work order
POST   /transport/maintenance/providers/{id}/work-orders/{wo_id}/complete # Complete work order

# Performance & Evaluation
GET    /transport/maintenance/providers/{id}/performance         # Performance metrics
POST   /transport/maintenance/providers/{id}/evaluate            # Submit evaluation
GET    /transport/maintenance/providers/{id}/evaluations         # List evaluations

# Contract Management
GET    /transport/maintenance/providers/{id}/contracts           # List contracts
POST   /transport/maintenance/providers/{id}/contracts           # Create contract
PUT    /transport/maintenance/providers/{id}/contracts/{contract_id} # Update contract
```

## Frontend Component Structure

### Main Provider Management Pages
```
/transport/maintenance/providers/
├── index.tsx                    # Provider list with filters and search
├── create.tsx                   # New provider registration form
├── [id]/
│   ├── show.tsx                # Provider profile and overview
│   ├── edit.tsx                # Edit provider details
│   ├── documents.tsx           # Document management
│   ├── work-orders.tsx         # Work order management
│   ├── performance.tsx         # Performance dashboard
│   ├── evaluations.tsx         # Evaluation history
│   └── contracts.tsx           # Contract management
```

### Key Components
```
components/ServiceProvider/
├── ProviderCard.tsx            # Provider summary card
├── ProviderForm.tsx            # Provider registration/edit form
├── DocumentUpload.tsx          # Document upload component
├── WorkOrderForm.tsx           # Work order creation form
├── EvaluationForm.tsx          # Provider evaluation form
├── PerformanceChart.tsx        # Performance visualization
├── ContractForm.tsx            # Contract management form
└── ProviderStatusBadge.tsx     # Status indicator component
```

## Implementation Phases

### Phase 1: Core Provider Management (Week 1-2)
- [ ] Database migrations for core tables
- [ ] Provider CRUD operations
- [ ] Basic provider listing and search
- [ ] Provider registration form
- [ ] Document upload functionality
- [ ] Basic status management (approve/suspend)

### Phase 2: Work Order Management (Week 3-4)
- [ ] Work order creation and assignment
- [ ] Provider work order acceptance/rejection
- [ ] Work order status tracking
- [ ] Integration with maintenance system
- [ ] Notification system for work orders

### Phase 3: Performance & Evaluation (Week 5-6)
- [ ] Performance metrics calculation
- [ ] Evaluation forms and submission
- [ ] Performance dashboards and charts
- [ ] Provider comparison tools
- [ ] Automated performance alerts

### Phase 4: Advanced Features (Week 7-8)
- [ ] Contract management system
- [ ] Advanced reporting and analytics
- [ ] Risk assessment tools
- [ ] Automated workflows
- [ ] Mobile-responsive design

## Key Features to Implement First

1. **Provider Registration & Approval Workflow**
   - Multi-step registration form
   - Document upload and verification
   - Approval workflow with notifications

2. **Work Order Management**
   - Create work orders from maintenance requests
   - Provider selection based on capabilities
   - Status tracking and notifications

3. **Performance Dashboard**
   - Real-time performance metrics
   - Visual charts and comparisons
   - Performance alerts and recommendations

4. **Document Management**
   - Secure document storage
   - Expiry date tracking
   - Verification workflow

This approach provides a comprehensive yet practical system that addresses real-world service provider management needs while being implementable in phases.