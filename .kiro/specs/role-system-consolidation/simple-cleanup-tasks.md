# Simple Role System Cleanup - Development Environment

## Overview
Since we're in development, we can simply delete the legacy string-based role system and keep only the relationship-based system. This is much simpler than a complex migration.

## Simple Cleanup Tasks

- [x] 1. Remove Legacy Role Column from Database
  - Create migration to drop `role` column from users table
  - Drop index on `role` column
  - Keep only `role_id` foreign key system
  - _Requirements: Remove legacy system entirely_

- [x] 2. Update User Model
  - Remove `role` from fillable array
  - Remove all ROLE_* constants (ROLE_SYSTEM_ADMIN, etc.)
  - Update hasRole() method to use relationship only
  - Remove string-based role checking logic
  - _Requirements: Use relationship system exclusively_

- [x] 3. Fix User Factories and Seeders
  - Update UserFactory to only set role_id (remove role string)
  - Update all seeders to use role relationships
  - Remove any string role assignments
  - Ensure all test users get proper role_id values
  - _Requirements: Consistent role assignment in development data_

- [x] 4. Update Services to Use Relationships Only
  - Fix UserService to use role_id instead of role strings
  - Update DashboardService to use relationship-based role detection
  - Fix SearchService role filtering to use relationships
  - Remove all string-based role queries
  - _Requirements: Service layer consistency_

- [x] 5. Fix Authentication and Authorization
  - Update middleware to use relationship-based role checking
  - Fix all policy classes to use hasRole() with relationships
  - Update route protection to use relationship roles
  - Remove string-based authorization checks
  - _Requirements: Proper authorization using relationships_

- [x] 6. Update Frontend Integration
  - Fix Inertia middleware to send relationship role data
  - Update React components to use role.name instead of role string
  - Fix role display to use role.display_name
  - Remove string-based role handling in frontend
  - _Requirements: Frontend consistency with relationship data_

- [x] 7. Fix CLI Commands
  - Update NormalizeUserRoles command to work with role_id
  - Fix user creation commands to assign role_id
  - Remove string-based role assignment in commands
  - Add validation for role existence in roles table
  - _Requirements: CLI consistency with relationship system_

- [x] 8. Clean Up Code References
  - Remove all references to User::ROLE_* constants
  - Update all string-based role queries to use relationships
  - Fix any remaining hasRole() calls that expect strings
  - Remove deprecated role-related methods
  - _Requirements: Code cleanup and consistency_

- [ ] 9. Fix Current Data Issues
  - Update existing users to have proper role_id values
  - Fix TRP001 user and any others with mismatched role data
  - Ensure all users have valid role relationships
  - Remove any orphaned role string data
  - _Requirements: Fix current development data_

- [ ] 10. Add Basic Tests
  - Test User model role methods work with relationships
  - Test authentication redirects users to correct dashboards
  - Test role-based authorization works properly
  - Test frontend receives correct role data
  - _Requirements: Verify system works after cleanup_

## Immediate Fix for Current Issue

- [ ] Quick Fix: Update TRP001 and Similar Users
  - Find all users with role_id but wrong role string
  - Either remove role column entirely or sync it with role_id
  - Test that transport officers get redirected correctly
  - _Requirements: Fix immediate authentication issues_

This approach is much simpler and appropriate for a development environment!