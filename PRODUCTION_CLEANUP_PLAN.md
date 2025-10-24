# Production Cleanup Plan

## ✅ COMPLETED
- [x] Removed PersonalNumberGuard and PersonalNumberUserProvider
- [x] Removed EnhancedCsrfProtection middleware
- [x] Fixed sessions table user_id column type (bigint -> varchar)
- [x] Implemented standard Laravel authentication with personal_number
- [x] Re-enabled CSRF protection
- [x] Re-enabled BelongsToTenant trait for multi-tenancy
- [x] Re-enabled TenantMiddleware for multi-tenancy

## 🟡 NEXT STEPS (Priority Order)

### Phase 1: Core Security (Week 1)
- [ ] **Auditable Trait** - Re-enable and test audit logging
- [ ] **SessionTimeoutMiddleware** - Adapt to standard Laravel auth
- [ ] **SessionActivityMiddleware** - Adapt to standard Laravel auth

### Phase 2: Enhanced Security (Week 2)  
- [ ] **SecurityHardeningMiddleware** - Review and adapt security rules
- [ ] **InputSanitizationMiddleware** - Fix to not break login credentials

### Phase 3: Cleanup (Week 3)
- [ ] **AuditLogMiddleware** - Evaluate if needed (might be redundant)
- [ ] Remove any remaining orphaned code
- [ ] Performance optimization

## 🔴 ADAPTATION REQUIRED

Each middleware needs to be updated to work with:
- Standard Laravel Auth::attempt() instead of PersonalNumberGuard
- personal_number as username field instead of email
- Standard Laravel session structure
- New User model authentication methods

## 📋 TESTING CHECKLIST

For each re-enabled component:
- [ ] Login still works
- [ ] Session management works  
- [ ] Multi-tenancy works
- [ ] Audit logging works (when enabled)
- [ ] Security features don't break legitimate requests