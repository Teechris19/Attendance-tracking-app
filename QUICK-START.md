# QUICK START GUIDE

Jump to the section you need right now.

---

## 🚀 I Want to Start Coding RIGHT NOW

### 1. Clone & Setup (5 minutes)

```bash
# Clone repo
git clone <repo> attendanceApp
cd attendanceApp

# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Database
mysql -u root -e "CREATE DATABASE attendance_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Update .env
# DB_DATABASE=attendance_app
# DB_USERNAME=root
# DB_PASSWORD=

# Run migrations
php artisan migrate
php artisan db:seed --class=SubscriptionPlanSeeder

# Build and serve
npm run build
php artisan serve
```

### 2. Start Coding

```bash
# Terminal 1 - PHP server
php artisan serve

# Terminal 2 - Tailwind CSS watch
npm run dev

# Visit http://localhost:8000
```

---

## 📚 I Need Documentation for a Feature

| Feature | File |
|---------|------|
| **Architecture & Setup** | [00-PROJECT-OVERVIEW.md](00-PROJECT-OVERVIEW.md) |
| **Database Schema** | [01-DATABASE-SCHEMA.md](01-DATABASE-SCHEMA.md) |
| **Authentication** | [02-AUTHENTICATION-MULTITENANCY.md](02-AUTHENTICATION-MULTITENANCY.md) |
| **Attendance Tracking** | [03-ATTENDANCE-TRACKING.md](03-ATTENDANCE-TRACKING.md) |
| **Groups Management** | [04-GROUPS-MANAGEMENT.md](04-GROUPS-MANAGEMENT.md) |
| **Dashboard & Reports** | [05-DASHBOARD-REPORTING.md](05-DASHBOARD-REPORTING.md) |
| **Anti-Fraud & Security** | [06-ANTI-FRAUD-DATA-INTEGRITY.md](06-ANTI-FRAUD-DATA-INTEGRITY.md) |
| **Exports & Imports** | [07-EXPORTS-IMPORTS.md](07-EXPORTS-IMPORTS.md) |
| **Subscription Tiers** | [08-SAAS-FOUNDATION.md](08-SAAS-FOUNDATION.md) |
| **Implementation Details** | [10-DETAILED-IMPLEMENTATION-GUIDE.md](10-DETAILED-IMPLEMENTATION-GUIDE.md) |
| **Deployment & Config** | [11-CONFIGURATION-DEPLOYMENT.md](11-CONFIGURATION-DEPLOYMENT.md) |
| **Testing** | [12-TESTING-STRATEGY.md](12-TESTING-STRATEGY.md) |
| **API Reference** | [13-API-SPECIFICATION.md](13-API-SPECIFICATION.md) |

---

## 🏗️ Development by Phase

### Phase 1: Foundation (Weeks 1-2)
```
Week 1: Project setup
  - [Create Laravel + Livewire project](#setup)
  - Set up database (MySQL)
  - Configure environments
  - Initialize git

Week 2: Authentication & Multi-Tenancy
  - User registration
  - Organization creation
  - Login/logout
  - Multi-tenant data isolation
  - See: 02-AUTHENTICATION-MULTITENANCY.md
```

### Phase 2: Core Features (Weeks 3-6)
```
Week 3: Attendance Tracking
  - Check-in system
  - Grace periods
  - Status determination
  - See: 03-ATTENDANCE-TRACKING.md

Week 4: Groups Management
  - Create groups
  - Assign members
  - Bulk operations
  - See: 04-GROUPS-MANAGEMENT.md

Week 5-6: Dashboard & Reports
  - Real-time stats
  - Charts & trends
  - Exports (CSV)
  - See: 05-DASHBOARD-REPORTING.md
```

### Phase 3: Security & SaaS (Weeks 7-8)
```
Week 7: Anti-Fraud
  - Duplicate prevention
  - IP logging
  - Fraud alerts
  - See: 06-ANTI-FRAUD-DATA-INTEGRITY.md

Week 8: SaaS Foundation
  - Subscription plans
  - Usage tracking
  - Feature flags
  - See: 08-SAAS-FOUNDATION.md
```

### Phase 4: Polish & Deploy (Weeks 9-10)
```
Week 9: UI/UX Polish
  - Responsive design
  - Performance optimization
  - Testing

Week 10: Production Deployment
  - See: 11-CONFIGURATION-DEPLOYMENT.md
  - SSL, backups, monitoring
```

---

## 🛠️ Common Commands

### Development
```bash
# Serve application
php artisan serve

# Watch CSS changes
npm run dev

# Build assets
npm run build

# Clear caches
php artisan cache:clear
php artisan config:clear
```

### Database
```bash
# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Fresh database (delete all data)
php artisan migrate:fresh --seed

# Create migration
php artisan make:migration create_table_name

# Create model with migration
php artisan make:model ModelName -m
```

### Code Generation
```bash
# Create Livewire component
php artisan livewire:make ComponentName

# Create controller
php artisan make:controller ControllerName

# Create model
php artisan make:model ModelName

# Create service class
php artisan make:class Services/ServiceName
```

### Testing
```bash
# Run all tests
php artisan test

# Run specific test
php artisan test tests/Feature/AuthTest.php

# With coverage
php artisan test --coverage
```

### Deployment
```bash
# Cache config (production)
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Create database backup
mysqldump -u root attendance_app > backup.sql
```

---

## 📁 Project Structure Reference

```
app/
├── Models/              ← Database models (User, Organization, etc)
├── Http/
│   ├── Controllers/     ← Route handlers
│   └── Middleware/      ← Request filters (auth, tenancy, etc)
├── Livewire/            ← Real-time components
├── Services/            ← Business logic (AttendanceService, etc)
└── Traits/              ← Reusable code (BelongsToOrganization, etc)

database/
├── migrations/          ← Database schema files
└── seeders/             ← Seed data (SubscriptionPlanSeeder)

resources/
├── views/               ← Blade templates
└── css/                 ← Tailwind CSS

routes/
├── web.php              ← Web routes
└── api.php              ← API routes (Phase 2)

tests/
├── Feature/             ← Integration tests
└── Unit/                ← Unit tests
```

---

## 🔐 Important Security Notes

**ALWAYS**:
- Use environment variables for secrets
- Hash passwords with bcrypt
- Validate all user input
- Escape output in views
- Use HTTPS in production
- Check user permissions before actions

**NEVER**:
- Commit `.env` files
- Store passwords in code
- Trust user input
- Allow SQL injection (use Eloquent)
- Disable CSRF protection

---

## 🚢 Deployment Quick Checklist

Before going live:

```
✅ All tests passing
✅ Security audit completed
✅ Database indexed
✅ SSL certificate installed
✅ Backups configured
✅ Monitoring setup
✅ Rate limiting enabled
✅ Documentation complete
```

See full checklist: [11-CONFIGURATION-DEPLOYMENT.md](11-CONFIGURATION-DEPLOYMENT.md)

---

## 🐛 Debugging Tips

### PHP/Laravel Debugging
```php
// Log to storage/logs/laravel.log
Log::info('Debug message', ['key' => $value]);

// Dump and die
dd($variable);
dump($variable);

// Use Laravel Telescope (dev)
php artisan telescope:install
```

### Database Debugging
```bash
# Check migrations
php artisan migrate:status

# See SQL queries
DB::enableQueryLog();
dd(DB::getQueryLog());
```

### Livewire Component Debugging
```javascript
// In browser console
Livewire.debug()
```

---

## 📞 Helpful Resources

### Laravel Documentation
- [Laravel Docs](https://laravel.com/docs)
- [Livewire Docs](https://livewire.laravel.com)
- [Laravel Eloquent](https://laravel.com/docs/eloquent)
- [Laravel Blade](https://laravel.com/docs/blade)

### Third-Party
- [Tailwind CSS](https://tailwindcss.com)
- [Chart.js](https://www.chartjs.org)
- [Composer Packages](https://packagist.org)

---

## 💬 Quick Problem Solver

### "Port 8000 already in use"
```bash
php artisan serve --port=8001
```

### "Database connection failed"
```bash
# Check .env DB credentials
php artisan config:clear
php artisan tinker  # Test DB connection
```

### "Livewire component not updating"
```php
// Add wire:key if needed
<div wire:key="component-{{ $id }}">
```

### "Migrations failing"
```bash
# Check migration order
php artisan migrate:status

# Rollback and retry
php artisan migrate:rollback
php artisan migrate
```

### "Permission denied" errors
```bash
# Fix permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data .
```

---

## 📖 Reading Order for Learning

**Start here if you're new:**
1. [README.md](README.md) - Project overview
2. [00-PROJECT-OVERVIEW.md](00-PROJECT-OVERVIEW.md) - Architecture
3. [01-DATABASE-SCHEMA.md](01-DATABASE-SCHEMA.md) - Data models
4. [10-DETAILED-IMPLEMENTATION-GUIDE.md](10-DETAILED-IMPLEMENTATION-GUIDE.md) - Step-by-step code

**Then choose your focus:**
- Auth? → [02-AUTHENTICATION-MULTITENANCY.md](02-AUTHENTICATION-MULTITENANCY.md)
- Attendance? → [03-ATTENDANCE-TRACKING.md](03-ATTENDANCE-TRACKING.md)
- Testing? → [12-TESTING-STRATEGY.md](12-TESTING-STRATEGY.md)
- Deploying? → [11-CONFIGURATION-DEPLOYMENT.md](11-CONFIGURATION-DEPLOYMENT.md)

---

## 🎯 MVP Timeline

```
Week 1-2:   Foundation (auth, database)
Week 3-6:   Core features (attendance, groups, dashboard)
Week 7-8:   Security & SaaS (anti-fraud, subscriptions)
Week 9-10:  Polish & Launch (testing, deployment)

Total: 10 weeks to production MVP
```

---

## 🚀 Next Steps

1. **Setup**: Follow steps above
2. **Learn**: Read documentation for your task
3. **Code**: Use the examples provided
4. **Test**: Write tests (see 12-TESTING-STRATEGY.md)
5. **Deploy**: Follow deployment guide

---

**Questions?** Check the relevant markdown file or search the documentation.

**Need code examples?** Search for `code` or `example` in the docs.

**Ready to deploy?** See [11-CONFIGURATION-DEPLOYMENT.md](11-CONFIGURATION-DEPLOYMENT.md)

---

Happy coding! 🎉

Last updated: Dec 23, 2025
