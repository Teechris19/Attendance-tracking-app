# COMMANDS QUICK REFERENCE

**Copy-paste ready commands for common development tasks.**

---

## 🚀 INITIAL SETUP

### Create New Laravel Project
```bash
composer create-project laravel/laravel attendanceApp "11.*"
cd attendanceApp
```

### Install Dependencies
```bash
# PHP/Composer packages
composer install

# NPM packages
npm install

# Livewire
composer require livewire/livewire

# Additional packages
composer require laravel/sanctum maatwebsite/excel dompdf/dompdf
```

### Environment Setup
```bash
cp .env.example .env
php artisan key:generate

# Update .env database credentials then:
mysql -u root -e "CREATE DATABASE attendance_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate
php artisan db:seed --class=SubscriptionPlanSeeder
```

### Start Development
```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

---

## 🗄️ DATABASE COMMANDS

### Create Migration
```bash
php artisan make:migration create_table_name
php artisan make:migration add_column_to_table_name
```

### Run Migrations
```bash
# Run all pending
php artisan migrate

# Fresh database (⚠️ deletes all data)
php artisan migrate:fresh

# Fresh with seed
php artisan migrate:fresh --seed

# Rollback last batch
php artisan migrate:rollback

# Status
php artisan migrate:status
```

### Seeding
```bash
# Run all seeders
php artisan db:seed

# Run specific seeder
php artisan db:seed --class=SubscriptionPlanSeeder

# Fresh with seeders
php artisan migrate:fresh --seed
```

### Database Console
```bash
# Laravel Tinker (interactive shell)
php artisan tinker

# Inside tinker:
>>> $user = User::first();
>>> $user->email
>>> User::all()
>>> \App\Models\Organization::create([...])
```

---

## 🏗️ CODE GENERATION

### Models
```bash
# Model only
php artisan make:model ModelName

# Model with migration
php artisan make:model ModelName -m

# Model with migration and controller
php artisan make:model ModelName -mc

# Model with all (factory, seeder, migration, controller, resource)
php artisan make:model ModelName -a
```

### Controllers
```bash
# Basic controller
php artisan make:controller ControllerName

# Resource controller (CRUD routes)
php artisan make:controller ControllerName --resource

# Invokable controller (single action)
php artisan make:controller ControllerName --invokable
```

### Livewire Components
```bash
# Create component
php artisan livewire:make ComponentName

# In nested directory
php artisan livewire:make Auth.LoginForm

# Component with model binding
php artisan livewire:make Users.EditUser --model=User
```

### Other
```bash
# Migration
php artisan make:migration migration_name

# Seeder
php artisan make:seeder SeederName

# Factory
php artisan make:factory ModelNameFactory

# Policy
php artisan make:policy ModelNamePolicy

# Middleware
php artisan make:middleware MiddlewareName

# Request
php artisan make:request StoreUserRequest

# Event
php artisan make:event EventName

# Listener
php artisan make:listener ListenerName

# Job
php artisan make:job JobName

# Command
php artisan make:command CommandName

# Service Provider
php artisan make:provider ServiceProviderName

# Notification
php artisan make:notification NotificationName

# Mail
php artisan make:mail MailClassName
```

---

## 🧪 TESTING

### Run Tests
```bash
# All tests
php artisan test

# Specific file
php artisan test tests/Feature/AuthTest.php

# Specific method
php artisan test tests/Feature/AuthTest.php::test_user_can_register

# With verbose output
php artisan test --verbose

# Stop on first failure
php artisan test --stop-on-failure

# Only failed tests
php artisan test --only-failures

# With coverage report
php artisan test --coverage

# HTML coverage report
php artisan test --coverage --coverage-html=coverage
```

### Create Tests
```bash
# Feature test
php artisan make:test AuthTest

# Unit test
php artisan make:test UserTest --unit

# Livewire component test
php artisan make:test Livewire/CheckInFormTest --pest
```

---

## 🔍 DEBUGGING

### Laravel Tinker
```bash
php artisan tinker

# Inside tinker:
>>> User::all()
>>> User::create(['name' => 'Test', 'email' => 'test@test.com', 'password' => bcrypt('pass')])
>>> User::first()->organizations
>>> DB::getQueryLog()
```

### Log Inspection
```bash
# View latest logs
tail -f storage/logs/laravel.log

# Real-time monitoring
tail -f storage/logs/laravel.log | grep -i error
```

### Debug Livewire
```javascript
// In browser console
Livewire.debug()
Livewire.logWireModelErrors()
```

---

## 📦 COMPOSER COMMANDS

### Install/Update
```bash
# Install dependencies
composer install

# Update all packages
composer update

# Update specific package
composer update laravel/framework

# Update with minimal changes
composer update --lock
```

### Require New Package
```bash
# Production
composer require package/name

# Development only
composer require --dev package/name

# Specific version
composer require package/name:^2.0
```

### Remove Package
```bash
composer remove package/name
```

### Optimize
```bash
# Generate autoloader
composer dump-autoload

# Dump with optimization
composer dump-autoload --optimize

# Dump for production
composer dump-autoload --optimize --no-dev --classmap-authoritative
```

### Check
```bash
# Outdated packages
composer outdated

# Check security vulnerabilities
composer audit
```

---

## 📝 NPM COMMANDS

### Install & Update
```bash
# Install dependencies
npm install

# Install specific package
npm install package-name

# Install dev package
npm install --save-dev package-name

# Update packages
npm update
```

### Build
```bash
# Development build
npm run dev

# Production build
npm run build

# Watch for changes (development)
npm run watch

# Development with hot reload
npm run dev -- --host
```

---

## 🚀 ARTISAN COMMANDS

### Server
```bash
# Start development server
php artisan serve

# Start on specific port
php artisan serve --port=8001

# Start on specific host
php artisan serve --host=0.0.0.0
```

### Cache & Config
```bash
# Clear all caches
php artisan cache:clear

# Clear config cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear

# Rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Queue
```bash
# Process queue
php artisan queue:work

# Process with delay
php artisan queue:work --sleep=3

# Restart queue
php artisan queue:restart

# Failed jobs
php artisan queue:failed
```

### Maintenance
```bash
# Down for maintenance
php artisan down

# Down with message
php artisan down --message="Upgrading database"

# Up from maintenance
php artisan up

# Check status
php artisan status
```

### Other
```bash
# List all commands
php artisan list

# Get command help
php artisan help migrate

# Tinker (REPL)
php artisan tinker

# Check Laravel version
php artisan --version

# App info
php artisan about
```

---

## 🐳 DOCKER COMMANDS

### Build & Run
```bash
# Start containers
docker-compose up -d

# Stop containers
docker-compose down

# View logs
docker-compose logs -f

# Specific service logs
docker-compose logs -f app
```

### Execute Commands
```bash
# Run command in container
docker exec -it attendance_app php artisan migrate

# Interactive bash
docker exec -it attendance_app bash

# Run command in database
docker exec -it attendance_db mysql -u root -p
```

### Database
```bash
# MySQL in container
docker exec -it attendance_db mysql -u root -p attendance_app

# Export database
docker exec attendance_db mysqldump -u root -p attendance_app > backup.sql

# Import database
docker exec -i attendance_db mysql -u root -p attendance_app < backup.sql
```

---

## 🔐 GIT COMMANDS

### Initial Setup
```bash
git init
git add .
git commit -m "Initial commit"
git remote add origin https://github.com/user/repo.git
git branch -M main
git push -u origin main
```

### Development
```bash
# Create feature branch
git checkout -b feature/attendance-tracking

# Check status
git status

# Stage changes
git add .

# Commit
git commit -m "feat: implement check-in system"

# Push to remote
git push origin feature/attendance-tracking

# Create pull request (on GitHub)
```

### Sync & Update
```bash
# Fetch from remote
git fetch origin

# Pull latest
git pull origin main

# Update current branch
git pull origin feature/xyz

# Merge branch
git merge feature/attendance-tracking
```

---

## 📱 MOBILE TESTING

### Device Testing
```bash
# Access from phone on network
php artisan serve --host=192.168.1.100 --port=8000

# Then visit: http://192.168.1.100:8000
```

### Browser Responsive Testing
```bash
# Chrome DevTools: F12 → Ctrl+Shift+M (Windows) or Cmd+Shift+M (Mac)
# Firefox DevTools: F12 → Ctrl+Shift+M (Windows) or Cmd+Shift+M (Mac)
```

---

## 🔧 USEFUL ALIASES

Add to `.bash_profile` or `.zshrc`:

```bash
alias art='php artisan'
alias tinker='php artisan tinker'
alias migrate='php artisan migrate'
alias migrate:fresh='php artisan migrate:fresh'
alias test='php artisan test'
alias serve='php artisan serve'
alias clear-all='php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear'
```

Then use:
```bash
art serve
art migrate:fresh
art test
clear-all
```

---

## 📊 MONITORING & LOGS

### Real-time Logs
```bash
# Watch Laravel log
tail -f storage/logs/laravel.log

# Watch with grep filter
tail -f storage/logs/laravel.log | grep ERROR

# Count errors
grep ERROR storage/logs/laravel.log | wc -l
```

### Database Logs
```bash
# Enable query logging in code
DB::enableQueryLog();
// ... your code ...
dd(DB::getQueryLog());

# Or in Tinker
>>> DB::enableQueryLog()
>>> User::all()
>>> dd(DB::getQueryLog())
```

### Performance Monitoring
```bash
# Check slow queries
grep -i slow storage/logs/laravel.log

# Top errors
grep ERROR storage/logs/laravel.log | head -20
```

---

## 🆘 TROUBLESHOOTING COMMANDS

### Check Health
```bash
# App status
php artisan about

# Configuration
php artisan config:show

# Route list
php artisan route:list

# Middleware list
php artisan middleware:list
```

### Fix Issues
```bash
# Fix permissions
sudo chown -R www-data:www-data .
sudo chmod -R 775 storage bootstrap/cache

# Regenerate app key
php artisan key:generate

# Clear everything
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Fresh start (dev only)
php artisan migrate:fresh --seed
```

---

## 💾 BACKUP & RESTORE

### Database Backup
```bash
# Backup
mysqldump -u root -p attendance_app > backup.sql

# Backup with compression
mysqldump -u root -p attendance_app | gzip > backup.sql.gz

# Docker backup
docker exec attendance_db mysqldump -u root -p attendance_app > backup.sql
```

### Restore
```bash
# Restore
mysql -u root -p attendance_app < backup.sql

# Restore from compressed
gunzip < backup.sql.gz | mysql -u root -p attendance_app

# Docker restore
docker exec -i attendance_db mysql -u root -p attendance_app < backup.sql
```

---

## 🚢 DEPLOYMENT COMMANDS

### Production Preparation
```bash
# Install without dev dependencies
composer install --no-dev --optimize-autoloader

# Build assets
npm run build

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Restart queue
php artisan queue:restart

# Verify
php artisan about
```

---

## 📚 HELP & DOCUMENTATION

### Online Help
```bash
# List all commands
php artisan list

# Help for specific command
php artisan help migrate

# Detailed help
php artisan help make:model --verbose
```

---

## 🎯 QUICK WORKFLOWS

### New Feature Development
```bash
# 1. Create branch
git checkout -b feature/xyz

# 2. Create models/migrations
php artisan make:model FeatureName -mc

# 3. Write tests
php artisan make:test FeatureNameTest

# 4. Run tests
php artisan test

# 5. Commit and push
git add .
git commit -m "feat: add feature xyz"
git push origin feature/xyz

# 6. Create PR on GitHub
```

### Bug Fix Workflow
```bash
git checkout -b fix/bug-name
# Fix code
php artisan test
git commit -m "fix: resolve bug description"
git push origin fix/bug-name
# Create PR
```

### Merge Feature
```bash
git checkout main
git pull origin main
git merge feature/xyz
php artisan migrate
php artisan test
git push origin main
```

---

**Print this page or bookmark for quick reference during development.**

Last updated: Dec 23, 2025
