# Universal Error Tracker & Solutions

## 🎯 Purpose
Track repetitive errors and their solutions to avoid repeating the same mistakes and improve development efficiency.

---

## 🚨 **React/Frontend Errors**

### **Error #001: Objects are not valid as a React child**
**Pattern:** `Error: Objects are not valid as a React child (found: object with keys {component, duration})`

**Root Cause:** Attempting to render JavaScript objects directly in JSX without converting them to strings or proper React elements.

**Common Locations:**
- Table cells (`<td>`) trying to render object data
- Components receiving object props instead of primitives
- API responses with nested objects being rendered directly

**Solution Pattern:**
```tsx
// ❌ Wrong - renders object directly
{ key: 'details', label: 'Details' }

// ✅ Correct - convert object to string
{ 
  key: 'details', 
  label: 'Details',
  render: (item) => {
    if (!item.details || typeof item.details !== 'object') {
      return 'N/A';
    }
    return Object.entries(item.details)
      .map(([key, value]) => `${key}: ${value}`)
      .join(', ');
  }
}
```

**Prevention:**
- Always use `render` functions for complex data types
- Validate data types before rendering
- Use TypeScript interfaces to catch these at compile time

---

## 🗄️ **Database Errors**

### **Error #002: PostgreSQL foreign_key_checks**
**Pattern:** `SQLSTATE[42704]: Undefined object: 7 ERROR: unrecognized configuration parameter "foreign_key_checks"`

**Root Cause:** Using MySQL-specific commands in PostgreSQL environment.

**Solution:**
```php
// ❌ MySQL-specific (doesn't work in PostgreSQL)
DB::statement('SET FOREIGN_KEY_CHECKS=0;');

// ✅ PostgreSQL-compatible
// Use delete() instead of truncate() or disable constraints properly
Model::query()->delete();
```

**Prevention:**
- Check database type before using DB-specific commands
- Use Laravel's database-agnostic methods when possible
- Test with the actual production database type

### **Error #003: Column does not exist**
**Pattern:** `SQLSTATE[42703]: Undefined column: 7 ERROR: column "auditable_id" of relation "audit_logs" does not exist`

**Root Cause:** Assuming table structure without checking actual schema.

**Solution:**
- Always check existing table structure before writing seeders/queries
- Use `Schema::getColumnListing('table_name')` to verify columns
- Match seeder data structure to actual table schema

---

## 🔧 **Laravel/PHP Errors**

### **Error #004: DateTime method not found**
**Pattern:** `Call to undefined method DateTime::toISOString()`

**Root Cause:** Using Carbon-specific methods on DateTime objects.

**Solution:**
```php
// ❌ Wrong - DateTime doesn't have toISOString()
fake()->dateTimeBetween('-30 days', 'now')->toISOString()

// ✅ Correct - wrap with Carbon
Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'))->toISOString()
```

---

## 📋 **Error Prevention Checklist**

### **Before Writing Code:**
- [ ] Check actual database schema vs assumptions
- [ ] Verify database type (MySQL vs PostgreSQL vs SQLite)
- [ ] Review existing similar implementations
- [ ] Check TypeScript interfaces for data structures

### **Before Rendering Data:**
- [ ] Validate data types in React components
- [ ] Use render functions for complex objects
- [ ] Test with real API data, not just mock data
- [ ] Handle null/undefined cases

### **Before Database Operations:**
- [ ] Test queries with actual database type
- [ ] Use Laravel's database-agnostic methods
- [ ] Check foreign key constraints
- [ ] Verify column names and types

---

## 🔄 **Common Patterns to Avoid**

1. **Assuming Database Type:** Always check if using MySQL vs PostgreSQL
2. **Direct Object Rendering:** Never render objects directly in React
3. **Hardcoded Table Structure:** Always verify actual schema
4. **Missing Type Checks:** Always validate data types before operations
5. **Copy-Paste Without Context:** Adapt code to actual environment

---

## 📈 **Success Metrics**

- **Error Reduction:** Track how often the same error types occur
- **Resolution Time:** Measure time from error to fix
- **Prevention Rate:** Count errors caught before deployment

**Target:** Reduce repetitive errors by 90% within 30 days.

---

*Last Updated: August 26, 2025*
*Next Review: September 26, 2025*