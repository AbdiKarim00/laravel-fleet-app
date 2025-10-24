# Archived Tenant System Migrations

This directory contains migration files from the old multi-tenant system that was converted to single-tenant.

**Archived on:** 2025-10-24 19:31:00
**Reason:** Single-tenant conversion completed - these migrations are no longer needed

## Archived Files:

- `2014_10_12_000003_create_tenant_branding_system.php` - Original tenant system migration
- `2025_01_08_121000_add_tenant_id_to_users_table.php` - Original tenant system migration
- `2025_08_11_182735_add_domain_fields_to_tenants_table.php` - Original tenant system migration
- `2025_08_23_120004_create_tenant_branding_table.php` - Original tenant system migration

## Migration Process Files (Kept in main directory):

- `2025_08_28_073315_create_tenant_data_backup_with_validation.php` - Data backup
- `2025_08_28_074641_migrate_tenant_branding_to_system_branding.php` - Branding migration
- `2025_08_28_075545_migrate_tenant_configurations_to_global.php` - Config migration
- `2025_08_28_081645_remove_tenant_id_from_users_table.php` - User table cleanup
- `2025_08_28_090000_drop_tenant_related_tables.php` - Table cleanup
- `2025_08_28_090001_remove_remaining_tenant_id_columns.php` - Final cleanup
- `2025_08_28_090002_cleanup_obsolete_tenant_migrations.php` - This cleanup migration

These migration process files document the conversion from multi-tenant to single-tenant and should be kept for historical reference.
