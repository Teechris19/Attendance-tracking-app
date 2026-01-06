# AttendanceApp - Multi-Tenant SaaS Attendance Management

A production-ready attendance tracking system for schools, churches, offices, and events built with Laravel & Livewire.

## Documentation Index

Read these in order:

1. **[00-PROJECT-OVERVIEW.md](00-PROJECT-OVERVIEW.md)** - Architecture, tech stack, project structure
2. **[01-DATABASE-SCHEMA.md](01-DATABASE-SCHEMA.md)** - Data models, migrations, ER diagram
3. **[02-AUTHENTICATION-MULTITENANCY.md](02-AUTHENTICATION-MULTITENANCY.md)** - Auth flow, org isolation, RBAC
4. **[03-ATTENDANCE-TRACKING.md](03-ATTENDANCE-TRACKING.md)** - Check-in system, grace periods, status rules
5. **[04-GROUPS-MANAGEMENT.md](04-GROUPS-MANAGEMENT.md)** - Group creation, member assignment, bulk operations
6. **[05-DASHBOARD-REPORTING.md](05-DASHBOARD-REPORTING.md)** - Analytics, charts, real-time stats
7. **[06-ANTI-FRAUD-DATA-INTEGRITY.md](06-ANTI-FRAUD-DATA-INTEGRITY.md)** - Security, audit trail, duplicate prevention
8. **[07-EXPORTS-IMPORTS.md](07-EXPORTS-IMPORTS.md)** - Data export (CSV/Excel), bulk imports
9. **[08-SAAS-FOUNDATION.md](08-SAAS-FOUNDATION.md)** - Subscription tiers, usage limits, billing
10. **[09-DEVELOPMENT-ROADMAP.md](09-DEVELOPMENT-ROADMAP.md)** - Timeline, implementation plan, milestones

---

## Quick Start

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Composer
- Node.js & npm (for Tailwind CSS)

### Setup

```bash
# Clone repo
git clone <repo-url> attendanceApp
cd attendanceApp

# Install dependencies
composer install
npm install

# Configure environment
cp .env.example .env
php artisan key:generate

# Setup database
php artisan migrate
php artisan db:seed --class=SubscriptionPlanSeeder

# Build assets
npm run build

# Start dev server
php artisan serve
```

Visit `http://localhost:8000` and register your organization.

---

## MVP Features

### ✅ Complete (MVP)
- Multi-tenant organization setup
- User authentication (email/password)
- Role-based access (Admin/Member)
- Attendance check-in (self + admin)
- Grace period for late arrivals (5-15 min)
- Group/class management
- Dashboard with stats & trends
- CSV exports
- Anti-fraud detection (IP logging, duplicate prevention)
- Audit trail logging
- Basic subscription tiers (Free/Pro/Enterprise)

### ❌ Not Included (Deliberate)
- Mobile apps (Phase 3)
- Automated billing (manual MVP)
- SSO/OAuth (Phase 2)
- QR code scanning (Phase 2)
- GPS tracking (Phase 2)
- Advanced analytics/AI (Phase 2)

---

## Key Decisions

**Why Laravel + Livewire?**
- Real-time reactive components without writing JavaScript
- Built-in multi-tenancy support patterns
- Excellent testing framework
- Mature ecosystem

**Why MySQL?**
- ACID compliance for attendance data integrity
- Full-text search for group search
- JSON support for flexible metadata
- Proven at scale

**Why Tailwind CSS?**
- Rapid UI development
- Responsive design out of box
- No CSS to write (utility-first)
- Small bundle size

---

## Architecture Highlights

### Multi-Tenancy Strategy
```
URL: /org/{org_slug}
Data Isolation: All queries scoped by organization_id
Middleware: EnsureOrgBelongs checks user access
```

### Attendance Workflow
```
1. User selects group + rule
2. Service checks for duplicates
3. System determines status (present/late/absent)
4. Record created with IP + timestamp
5. Anti-fraud checks logged
6. Dashboard updates in real-time
```

### Anti-Fraud Layers
```
1. Duplicate prevention (one check-in per session)
2. IP sharing detection (same IP, multiple users)
3. Rapid check-in detection (spam prevention)
4. Rate limiting (5 attempts per minute)
5. Full audit trail (all changes logged)
```

---

## File Structure

```
attendanceApp/
├── app/
│   ├── Models/              # Eloquent models
│   ├── Services/            # Business logic (AttendanceService, etc)
│   ├── Livewire/            # Real-time components
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   └── Events/              # Event listeners
├── database/
│   ├── migrations/          # Schema files
│   └── seeders/             # Default data
├── resources/
│   ├── views/               # Blade templates
│   └── css/                 # Tailwind CSS
├── routes/
│   ├── web.php              # Web routes
│   └── api.php              # API routes (future)
├── tests/
│   ├── Feature/             # Integration tests
│   └── Unit/                # Unit tests
└── storage/
    └── app/logos/           # Organization logos
```

---

## Testing

Run tests:

```bash
# All tests
php artisan test

# Specific test file
php artisan test tests/Feature/AuthTest.php

# With coverage
php artisan test --coverage
```

Target: **80%+ code coverage** for critical paths

---

## Database Migrations

Run migrations:

```bash
# Fresh database (development)
php artisan migrate:fresh --seed

# Production deploy
php artisan migrate
```

---

## API Endpoints (Phase 2)

Future API support (Sanctum tokens):

```
POST   /api/auth/login           Login user
POST   /api/attendance/checkin   Check in user
GET    /api/reports/attendance   Get attendance report
GET    /api/groups              List user's groups
```

---

## Performance Targets

- **Page Load**: < 2 seconds
- **Check-in Response**: < 500ms
- **Dashboard Load**: < 1 second
- **Export Generation**: < 5 seconds
- **Concurrent Users**: 1000+
- **Database**: 10,000+ daily records

---

## Deployment

### Staging
```bash
git push origin main
# CI/CD runs tests
# Auto-deployed to staging.app.com
```

### Production
```bash
# Manual review
git tag v1.0.0
git push origin v1.0.0
# Deploy to production
```

---

## Security

- ✅ Data isolation per organization (critical)
- ✅ CSRF protection (Laravel middleware)
- ✅ XSS prevention (Blade escaping)
- ✅ SQL injection prevention (Eloquent)
- ✅ Password hashing (bcrypt)
- ✅ HTTPS enforced (production)
- ✅ Rate limiting on check-in
- ✅ Full audit trail logged
- ✅ Dependency scanning (Composer)
- ✅ Regular security updates

---

## Monitoring & Support

### Errors & Performance
- **Sentry**: Error tracking (production)
- **Telescope**: Local debugging (development)
- **Laravel Logs**: Application logs

### Backups
- Daily automated backups to S3
- 30-day retention
- Manual restore procedure documented

### Support Channels
- Email: support@attendanceapp.com
- Documentation: docs.attendanceapp.com
- Issue tracker: GitHub Issues

---

## Contributing

1. Create feature branch: `git checkout -b feature/xyz`
2. Make changes & commit: `git commit -m "feat: add xyz"`
3. Run tests: `php artisan test`
4. Push & create PR: `git push origin feature/xyz`
5. Code review & merge

---

## License

TBD (proprietary SaaS)

---

## FAQ

**Q: Can I self-host this?**  
A: Yes, we'll provide deployment guides in Phase 2. Currently built for cloud deployment.

**Q: What if I need mobile apps?**  
A: Coming in Phase 3 (Q3 2025). API will be available Phase 2.

**Q: How is pricing determined?**  
A: Based on user count and features. See 08-SAAS-FOUNDATION.md for tiers.

**Q: Is data encrypted?**  
A: At rest (AES-256 for sensitive fields) and in transit (HTTPS). See deployment guide.

**Q: Can I integrate with Google Classroom?**  
A: Coming Phase 2. Currently manual user/group import via CSV.

---

## Roadmap

- **MVP (Now)**: Core attendance tracking
- **Phase 2 (Q2 2025)**: Stripe billing, API, integrations
- **Phase 3 (Q3 2025)**: Mobile apps, QR scanning, AI insights

---

## Credits

Built with ❤️ for attendance tracking perfectionists.

---

For detailed implementation guidance, see individual markdown files (00-09).

**Latest Update**: Dec 23, 2025  
**Status**: MVP Planning Complete ✓
