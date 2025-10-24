-- Enable slow query logging in PostgreSQL
-- Run these commands as a superuser to enable slow query monitoring

-- Enable pg_stat_statements extension (if available)
CREATE EXTENSION IF NOT EXISTS pg_stat_statements;

-- Configure slow query logging
-- Log queries that take longer than 100ms
ALTER SYSTEM SET log_min_duration_statement = 100;

-- Log all DDL statements
ALTER SYSTEM SET log_statement = 'ddl';

-- Enable query statistics collection
ALTER SYSTEM SET track_activities = on;
ALTER SYSTEM SET track_counts = on;
ALTER SYSTEM SET track_io_timing = on;
ALTER SYSTEM SET track_functions = 'all';

-- Reload configuration
SELECT pg_reload_conf();

-- Verify settings
SELECT name, setting, unit 
FROM pg_settings 
WHERE name IN (
    'log_min_duration_statement', 
    'log_statement', 
    'track_activities',
    'track_counts'
);