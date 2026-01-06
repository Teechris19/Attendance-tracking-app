# 00 - PROJECT OVERVIEW & ARCHITECTURE

## Project Name
**AttendanceApp** - Multi-tenant SaaS Attendance Management System

## Vision
Build a versatile, trustworthy attendance tracking platform that serves schools, churches, offices, and events. Beat competitors through better multi-tenancy, light rule flexibility, anti-fraud basics, and seamless data exports.

---

## Tech Stack

### Backend
- **Framework**: Laravel 12+ (PHP 8.1+)
- **UI Framework**: Livewire 3 (real-time, reactive components)
- **Database**: MySQL 8.0+
- **Authentication**: Laravel Sanctum (API tokens + session-based)
- **File Storage**: AWS S3 or local disk for logo uploads
- **Queue**: Redis (for async tasks later)
- **Cache**: Redis (for performance)

### Frontend
- **Templating**: Laravel Blade + Livewire components
- **Styling**: Tailwind CSS
- **Icons**: Heroicons or Font Awesome
- **Charts/Analytics**: Chart.js or Alpine.js for interactivity

### DevOps/Deployment
- **Server**: Laravel Forge / Digital Ocean / AWS
- **CI/CD**: GitHub Actions
- **Monitoring**: Laravel Telescope (dev), Sentry (production)

---

## Project Structure

```
attendanceApp/
├── app/
│   ├── Models/
│   │   ├── User.php
│   │   ├── Organization.php
│   │   ├── Group.php
│   │   ├── Attendance.php
│   │   └── AttendanceRule.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   ├── Dashboard/
│   │   │   ├── Organization/
│   │   │   ├── Group/
│   │   │   └── Attendance/
│   │   └── Middleware/
│   │       ├── EnsureOrgBelongs.php
│   │       └── EnsureOrgTenancy.php
│   ├── Livewire/
│   │   ├── Auth/
│   │   ├── Dashboard/
│   │   ├── Attendance/
│   │   ├── Groups/
│   │   └── Reports/
│   ├── Services/
│   │   ├── AttendanceService.php
│   │   ├── OrgService.php
│   │   └── ReportService.php
│   └── Events/
│       └── AttendanceChecked.php
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── organizations/
│   │   ├── groups/
│   │   └── attendance/
│   └── css/
├── routes/
│   ├── web.php
│   └── api.php
├── tests/
│   ├── Feature/
│   └── Unit/
└── storage/
    └── app/logos/
```

---

## Multi-Tenancy Strategy

### Approach: Path-based Multi-Tenancy
- **URL Structure**: `https://app.com/org/{org_slug}` or subdomain `{org_slug}.app.com`
- **Data Isolation**: Middleware filters all queries by `organization_id`
- **Authentication**: Users belong to multiple orgs via `user_organization` pivot table
- **Roles**: Admin (full control) / Member (self check-in only)

### Database-Level Security
- Every table (except Users) includes `organization_id` foreign key
- Middleware `EnsureOrgBelongs` prevents data leakage between orgs
- Scoped queries via Model trait `BelongsToOrganization`

---

## Key Features Breakdown

| Feature | Status | Implementation |
|---------|--------|-----------------|
| Authentication & Multi-Tenancy | MVP | Laravel Auth + Sanctum |
| Basic Attendance Tracking | MVP | Livewire forms + Events |
| Groups/Classes/Departments | MVP | Polymorphic relationships |
| Grace Period for Late Tagging | MVP | Attendance rules + timestamps |
| Anti-Fraud (IP/Timestamp logging) | MVP | Middleware + Model attributes |
| Simple Dashboard | MVP | Livewire components + Charts.js |
| CSV/Excel Export | MVP | Laravel Excel package |
| Basic Pricing Tiers | Post-MVP | Feature flags + subscription logic |
| SSO/Custom Fields | Phase 2 | JWT/OAuth + extensible schemas |
| Mobile App | Phase 3 | React Native or Flutter |

---

## Development Phases

### Phase 1: MVP (8-10 weeks)
1. Project setup & database schema
2. Authentication & multi-tenancy
3. Attendance tracking core
4. Groups management
5. Dashboard & basic reports
6. Anti-fraud & exports
7. Testing & deployment

### Phase 2: SaaS Maturity (4-6 weeks)
1. Subscription/billing (Stripe integration)
2. Feature flags for tier enforcement
3. Email notifications
4. Advanced dashboards

### Phase 3: Scale (ongoing)
1. Mobile apps
2. Integrations (Google, Slack)
3. AI-driven insights
4. QR code scanning

---

## Database Overview

**Core Tables**:
- `users` - System users (no org assignment yet)
- `organizations` - Tenant orgs (schools, churches, etc.)
- `user_organization` - Pivot (user belongs to org with role)
- `groups` - Classes, departments, event teams
- `group_members` - Pivot (user in group)
- `attendance` - Individual check-in records
- `attendance_rules` - Grace period, time windows, status rules
- `attendance_logs` - Audit trail (IP, duplicate flags)

**Detailed schema in 01-DATABASE-SCHEMA.md**

---

## Success Metrics (MVP)

- ✅ Zero data leakage between orgs (security audit)
- ✅ Sub-100ms attendance check-in response time
- ✅ Support 1000+ users per org without slowdown
- ✅ All reports exportable to CSV within 5 seconds
- ✅ Mobile-responsive UI (works on phones/tablets)
- ✅ 99% uptime on staging

---

## Next Steps

1. Start with **01-DATABASE-SCHEMA.md** for data structure
2. Follow **02-AUTHENTICATION-MULTITENANCY.md** for core auth flow
3. Then tackle each feature in sequence (03-07)
4. Reference **08-DEVELOPMENT-ROADMAP.md** for timeline

---

**Created**: Dec 23, 2025  
**Version**: 1.0 (MVP Planning)
