# 01 - DATABASE SCHEMA & DESIGN

## Entity Relationship Diagram (Conceptual)

```
User (1) ──────────────────────────── (N) Organization
         └─→ user_organization (pivot)

Organization (1) ──────────────────── (N) Group
Organization (1) ──────────────────── (N) AttendanceRule

Group (1) ──────────────────────────── (N) GroupMember
GroupMember ← (User)

User (1) ──────────────────────────── (N) Attendance
Group (1) ──────────────────────────── (N) Attendance

Attendance (1) ──────────────────────── (N) AttendanceLog
AttendanceRule (1) ──────────────────── (N) Attendance
```

---

## Table Definitions

### 1. `users`
**Purpose**: System-wide user accounts (no org data here, only auth).

```sql
CREATE TABLE users (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL
);
```

**Key Points**:
- Soft deletes enabled (deleted_at)
- No organization_id here—data isolation via pivot table
- email_verified_at for future email verification

---

### 2. `organizations`
**Purpose**: Tenant organizations (school, church, office, event).

```sql
CREATE TABLE organizations (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(255) UNIQUE NOT NULL,  -- For URL: /org/{slug}
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    logo_url VARCHAR(255) NULL,         -- S3 or local path
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    country VARCHAR(100) NULL,
    timezone VARCHAR(50) DEFAULT 'UTC',
    is_active BOOLEAN DEFAULT 1,
    subscription_tier VARCHAR(50) DEFAULT 'free',  -- 'free', 'pro', 'enterprise'
    max_users INT DEFAULT 50,
    max_groups INT DEFAULT 10,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX (slug),
    INDEX (subscription_tier)
);
```

**Key Points**:
- Slug for URL routing
- Timezone for localized attendance windows
- subscription_tier for future SaaS tiers
- Soft deletes for audit trail

---

### 3. `user_organization`
**Purpose**: Map users to orgs with roles (multi-tenancy pivot).

```sql
CREATE TABLE user_organization (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',  -- admin or member
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_org (user_id, organization_id),
    INDEX (organization_id),
    INDEX (role)
);
```

**Key Points**:
- Unique constraint prevents duplicate org memberships
- Role-based access control (admin can manage, member can self-check-in)
- is_active allows soft deactivation without deletion

---

### 4. `groups`
**Purpose**: Classes, departments, event teams, etc.

```sql
CREATE TABLE groups (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    organization_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    group_type ENUM('class', 'department', 'event', 'team') DEFAULT 'class',
    color VARCHAR(7) NULL,              -- Hex color for UI
    is_active BOOLEAN DEFAULT 1,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX (organization_id),
    INDEX (is_active),
    FULLTEXT INDEX (name)              -- For search
);
```

**Key Points**:
- group_type allows flexible grouping (not just "class")
- FULLTEXT index for group search
- Soft deletes for audit

---

### 5. `group_members`
**Purpose**: Assign users to groups (many-to-many).

```sql
CREATE TABLE group_members (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    group_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    is_active BOOLEAN DEFAULT 1,
    enrolled_at TIMESTAMP NULL,
    unenrolled_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_group_member (group_id, user_id),
    INDEX (user_id),
    INDEX (is_active)
);
```

**Key Points**:
- Unique constraint prevents duplicate memberships
- enrolled_at/unenrolled_at for membership history
- Users can be in multiple groups

---

### 6. `attendance_rules`
**Purpose**: Configurable rules per org (grace period, time windows, etc.).

```sql
CREATE TABLE attendance_rules (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    organization_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,         -- e.g., "Morning Session"
    starts_at TIME NOT NULL,            -- e.g., 08:00
    ends_at TIME NOT NULL,              -- e.g., 12:00
    grace_period_minutes INT DEFAULT 15, -- Late threshold (5-15 min)
    require_checkin BOOLEAN DEFAULT 1,   -- Mandatory check-in
    require_checkout BOOLEAN DEFAULT 0,  -- Optional checkout
    allow_self_checkin BOOLEAN DEFAULT 1,
    is_active BOOLEAN DEFAULT 1,
    day_of_week VARCHAR(50) NULL,       -- JSON array: ["Monday", "Wednesday", "Friday"]
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX (organization_id),
    INDEX (is_active)
);
```

**Key Points**:
- Flexible time windows per session
- grace_period_minutes: 5-15 min configurable (beats Buddy Punch)
- day_of_week as JSON for recurring rules
- allow_self_checkin for self-service flexibility

---

### 7. `attendance`
**Purpose**: Individual attendance check-ins.

```sql
CREATE TABLE attendance (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    organization_id BIGINT UNSIGNED NOT NULL,
    group_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    attendance_rule_id BIGINT UNSIGNED NULL,
    status ENUM('present', 'absent', 'late', 'excused') DEFAULT 'present',
    checked_in_at TIMESTAMP NULL,
    checked_out_at TIMESTAMP NULL,
    check_in_type ENUM('self', 'admin', 'api') DEFAULT 'self',
    marked_date DATE NOT NULL,          -- The date being marked (not check-in time)
    ip_address VARCHAR(45) NULL,        -- IPv4 or IPv6
    user_agent VARCHAR(255) NULL,       -- Browser/device info
    notes TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (attendance_rule_id) REFERENCES attendance_rules(id) ON DELETE SET NULL,
    INDEX (organization_id),
    INDEX (group_id),
    INDEX (user_id),
    INDEX (marked_date),
    UNIQUE KEY unique_daily_attendance (user_id, group_id, marked_date),  -- One check-in per session
    INDEX (status),
    INDEX (checked_in_at)
);
```

**Key Points**:
- UNIQUE constraint: One check-in per user per group per day (prevents duplicates)
- marked_date: The attendance date (separate from check-in time)
- Status: present/absent/late/excused (adds flexibility)
- ip_address + user_agent for anti-fraud logging
- Soft deletes for audit trail
- Multiple indexes for fast queries (reporting critical)

---

### 8. `attendance_logs`
**Purpose**: Audit trail and anti-fraud detection.

```sql
CREATE TABLE attendance_logs (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    attendance_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('checkin', 'checkout', 'manual_edit', 'duplicate_attempt', 'location_mismatch') DEFAULT 'checkin',
    message TEXT NULL,                  -- e.g., "Duplicate check-in attempt from same IP"
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    metadata JSON NULL,                 -- Extra data (device info, location, etc.)
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE CASCADE,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (organization_id),
    INDEX (user_id),
    INDEX (event_type),
    INDEX (created_at)
);
```

**Key Points**:
- Full audit trail for compliance
- Anti-fraud detection (duplicate attempts, location mismatches)
- JSON metadata for flexible logging
- Separate from attendance for performance

---

## Indexes Strategy

### Performance-Critical Indexes

```sql
-- Fast org-scoped queries
CREATE INDEX idx_org_user ON user_organization(organization_id, user_id);
CREATE INDEX idx_org_group ON groups(organization_id, is_active);
CREATE INDEX idx_org_attendance ON attendance(organization_id, marked_date, status);

-- Daily reports
CREATE INDEX idx_attendance_date_status ON attendance(marked_date, status, organization_id);

-- User history
CREATE INDEX idx_user_group_date ON attendance(user_id, group_id, marked_date);

-- Anti-fraud
CREATE INDEX idx_attendance_ip_time ON attendance(ip_address, checked_in_at);
```

---

## Relationships (Laravel Models)

```php
// User
- hasMany(UserOrganization)
- belongsToMany(Organization, 'user_organization')
- hasMany(Attendance)

// Organization
- belongsTo(User, 'created_by')
- hasMany(Group)
- hasMany(AttendanceRule)
- hasMany(Attendance)
- belongsToMany(User, 'user_organization')

// Group
- belongsTo(Organization)
- belongsTo(User, 'created_by')
- belongsToMany(User, 'group_members')
- hasMany(Attendance)

// Attendance
- belongsTo(Organization)
- belongsTo(Group)
- belongsTo(User)
- belongsTo(AttendanceRule)
- hasMany(AttendanceLog)

// AttendanceRule
- belongsTo(Organization)
- belongsTo(User, 'created_by')
- hasMany(Attendance)

// AttendanceLog
- belongsTo(Attendance)
- belongsTo(Organization)
- belongsTo(User)
```

---

## Migrations Order (Laravel)

Execute in this order:

1. `2025_01_01_000001_create_users_table.php`
2. `2025_01_01_000002_create_organizations_table.php`
3. `2025_01_01_000003_create_user_organization_table.php`
4. `2025_01_01_000004_create_groups_table.php`
5. `2025_01_01_000005_create_group_members_table.php`
6. `2025_01_01_000006_create_attendance_rules_table.php`
7. `2025_01_01_000007_create_attendance_table.php`
8. `2025_01_01_000008_create_attendance_logs_table.php`

**Reason**: Foreign keys require parent tables first.

---

## Data Isolation Strategy (Critical for Multi-Tenancy)

**Rule**: Every query must include `WHERE organization_id = ?`

**Implementation**:

```php
// In Model trait: app/Traits/BelongsToOrganization.php
trait BelongsToOrganization {
    public static function boot() {
        parent::boot();
        static::addGlobalScope('org', function($query) {
            if(auth()->check() && request()->route('org')) {
                $query->where('organization_id', auth()->user()->org()->id);
            }
        });
    }
}

// Use in models
class Attendance extends Model {
    use BelongsToOrganization;
}
```

**Middleware Protection** (see 02-AUTHENTICATION-MULTITENANCY.md):
- `EnsureOrgBelongs` verifies user has access to org
- Scope all queries via middleware-set context

---

## Database Backup & Security

- **Backups**: Daily automated to S3
- **Encryption**: Sensitive fields (IP logs) encrypted at rest
- **Access Control**: Read replicas for reporting (prevents locking)
- **Audit Logging**: All schema changes tracked

---

**Next**: See 02-AUTHENTICATION-MULTITENANCY.md for auth implementation.
