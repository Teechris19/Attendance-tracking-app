# 11 - CONFIGURATION & DEPLOYMENT GUIDE

## Complete Configuration and Production Setup

---

## PART 1: LOCAL DEVELOPMENT SETUP

### 1.1 Docker Setup (Optional but Recommended)

**File** (`docker-compose.yml`):

```yaml
version: '3.8'

services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: attendance_app
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
    ports:
      - "8000:8000"
    depends_on:
      - db
      - redis
    environment:
      - DB_HOST=db
      - DB_PORT=3306
      - DB_DATABASE=attendance_app
      - DB_USERNAME=attendance_user
      - DB_PASSWORD=attendance_password
      - REDIS_HOST=redis
      - REDIS_PORT=6379
    networks:
      - attendance

  db:
    image: mysql:8.0
    container_name: attendance_db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: attendance_app
      MYSQL_ROOT_PASSWORD: root_password
      MYSQL_PASSWORD: attendance_password
      MYSQL_USER: attendance_user
    ports:
      - "3306:3306"
    volumes:
      - ./docker/mysql:/var/lib/mysql
    networks:
      - attendance

  redis:
    image: redis:7-alpine
    container_name: attendance_redis
    restart: unless-stopped
    ports:
      - "6379:6379"
    networks:
      - attendance

  phpmyadmin:
    image: phpmyadmin:latest
    container_name: attendance_phpmyadmin
    restart: unless-stopped
    environment:
      PMA_HOST: db
      PMA_USER: root
      PMA_PASSWORD: root_password
    ports:
      - "8080:80"
    depends_on:
      - db
    networks:
      - attendance

networks:
  attendance:
    driver: bridge
```

**File** (`Dockerfile`):

```dockerfile
FROM php:8.1-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    mariadb-client \
    redis-tools \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy application
COPY . .

# Install dependencies
RUN composer install --no-interaction

# Set permissions
RUN chown -R www-data:www-data /var/www

EXPOSE 9000

CMD ["php-fpm"]
```

**Start Docker**:

```bash
docker-compose up -d

# Access container
docker exec -it attendance_app bash

# Run migrations
docker exec attendance_app php artisan migrate

# Seed data
docker exec attendance_app php artisan db:seed --class=SubscriptionPlanSeeder
```

### 1.2 Manual Setup (Without Docker)

```bash
# Prerequisites
php -v  # PHP 8.1+
mysql --version  # MySQL 8.0+
composer --version

# Create database
mysql -u root -p << EOF
CREATE DATABASE attendance_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON attendance_app.* TO 'attendance_user'@'localhost' IDENTIFIED BY 'strong_password';
FLUSH PRIVILEGES;
EOF

# Setup environment
cp .env.example .env
php artisan key:generate

# Update .env
# DB_DATABASE=attendance_app
# DB_USERNAME=attendance_user
# DB_PASSWORD=strong_password

# Install dependencies
composer install
npm install

# Run migrations
php artisan migrate

# Seed data
php artisan db:seed --class=SubscriptionPlanSeeder

# Build assets
npm run build

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start servers
php artisan serve                    # Terminal 1
npm run dev                         # Terminal 2 (for Tailwind watch)
```

### 1.3 IDE Setup (VS Code)

**File** (`.vscode/extensions.json`):

```json
{
  "recommendations": [
    "felixbecker.php-intellisense",
    "bmewburn.vscode-intelephense-client",
    "onecentlin.laravel-extension-pack",
    "ryannaddy.laravel-artisan",
    "mhutchie.git-graph",
    "bradlc.vscode-tailwindcss",
    "ecmel.vscode-html-css"
  ]
}
```

**File** (`.vscode/launch.json`):

```json
{
  "version": "0.2.0",
  "configurations": [
    {
      "name": "Listen for Xdebug",
      "type": "php",
      "request": "listen",
      "port": 9003,
      "pathMapping": {
        "/var/www": "${workspaceFolder}"
      }
    }
  ]
}
```

---

## PART 2: ENVIRONMENT CONFIGURATION

### 2.1 Production Environment Variables

**File** (`.env.production`):

```env
APP_NAME="AttendanceApp"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.attendanceapp.com

# Database
DB_CONNECTION=mysql
DB_HOST=your-db-host.rds.amazonaws.com
DB_PORT=3306
DB_DATABASE=attendance_app_prod
DB_USERNAME=admin_user
DB_PASSWORD=generate_strong_password_here
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

# Cache & Session
CACHE_DRIVER=redis
SESSION_DRIVER=cookie
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=your-redis-endpoint.cache.amazonaws.com
REDIS_PASSWORD=redis_password
REDIS_PORT=6379

# File Storage (S3 for production)
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=attendance-app-production
AWS_URL=https://attendance-app-production.s3.amazonaws.com
AWS_ENDPOINT=

# Mail Configuration
MAIL_MAILER=ses
MAIL_HOST=email-smtp.us-east-1.amazonaws.com
MAIL_PORT=587
MAIL_USERNAME=your_smtp_username
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@attendanceapp.com
MAIL_FROM_NAME="Attendance App"

# Security
APP_KEY=base64:your_app_key_here
SESSION_SECURE_COOKIES=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Monitoring
SENTRY_LARAVEL_DSN=https://your-sentry-dsn@sentry.io/your-project-id
LOG_CHANNEL=stack
LOG_LEVEL=notice

# Rate Limiting
RATE_LIMIT_PER_MINUTE=60

# Timezone
APP_TIMEZONE=UTC
```

### 2.2 Cache Configuration

**File** (`config/cache.php` - partial):

```php
return [
    'default' => env('CACHE_DRIVER', 'redis'),

    'stores' => [
        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ],
    ],

    'prefix' => env('CACHE_PREFIX', 'attendance_cache_'),
];
```

### 2.3 Queue Configuration

**File** (`config/queue.php` - partial):

```php
return [
    'default' => env('QUEUE_CONNECTION', 'redis'),

    'connections' => [
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('QUEUE_NAME', 'default'),
            'retry_after' => 90,
            'block_for' => null,
        ],
    ],
];
```

---

## PART 3: DATABASE OPTIMIZATION

### 3.1 Production Index Strategy

**File** (`database/migrations/2025_01_15_add_performance_indexes.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attendance queries (most common)
        DB::statement('CREATE INDEX idx_attendance_org_date_status ON attendance(organization_id, marked_date, status)');
        DB::statement('CREATE INDEX idx_attendance_user_group_date ON attendance(user_id, group_id, marked_date)');
        DB::statement('CREATE INDEX idx_attendance_ip_time ON attendance(ip_address, checked_in_at)');

        // User organization queries
        DB::statement('CREATE INDEX idx_user_org_role ON user_organization(organization_id, user_id, role)');

        // Group queries
        DB::statement('CREATE INDEX idx_group_org_active ON groups(organization_id, is_active)');

        // Attendance logs (fraud detection)
        DB::statement('CREATE INDEX idx_logs_org_event_time ON attendance_logs(organization_id, event_type, created_at)');
        DB::statement('CREATE INDEX idx_logs_ip_time ON attendance_logs(ip_address, created_at)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX idx_attendance_org_date_status ON attendance');
        DB::statement('DROP INDEX idx_attendance_user_group_date ON attendance');
        DB::statement('DROP INDEX idx_attendance_ip_time ON attendance');
        DB::statement('DROP INDEX idx_user_org_role ON user_organization');
        DB::statement('DROP INDEX idx_group_org_active ON groups');
        DB::statement('DROP INDEX idx_logs_org_event_time ON attendance_logs');
        DB::statement('DROP INDEX idx_logs_ip_time ON attendance_logs');
    }
};
```

### 3.2 Database Backup Strategy

**Bash Script** (`scripts/backup-db.sh`):

```bash
#!/bin/bash

# Database Backup Script
# Backs up to S3 with 30-day retention

DB_HOST="your-db-host.rds.amazonaws.com"
DB_USER="admin_user"
DB_PASS="your_password"
DB_NAME="attendance_app_prod"
S3_BUCKET="s3://attendance-app-backups"
BACKUP_DIR="/var/backups/attendance"

# Create backup directory
mkdir -p $BACKUP_DIR

# Timestamp
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="$BACKUP_DIR/attendance_backup_$TIMESTAMP.sql.gz"

# Backup database
mysqldump -h $DB_HOST -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_FILE

# Upload to S3
aws s3 cp $BACKUP_FILE $S3_BUCKET/

# Remove local backup older than 7 days
find $BACKUP_DIR -name "*.sql.gz" -mtime +7 -delete

# Log
echo "Backup completed: $BACKUP_FILE" >> /var/log/attendance-backup.log
```

**Schedule Backup** (Crontab):

```bash
# Run backup daily at 2 AM UTC
0 2 * * * /home/deploy/attendance-app/scripts/backup-db.sh
```

---

## PART 4: SECURITY HARDENING

### 4.1 SSL/HTTPS Configuration

**File** (`config/app.php` - partial):

```php
'url' => env('APP_URL', 'https://app.attendanceapp.com'),

'asset_url' => env('ASSET_URL'),

// Force HTTPS
'secure' => env('APP_SECURE', true),
```

**Force HTTPS in Middleware** (`app/Http/Middleware/ForceHttps.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;

class ForceHttps
{
    public function handle($request, Closure $next)
    {
        if (app()->environment('production')) {
            if (!$request->secure()) {
                return redirect()->secure($request->getPathAndQuery(), 301);
            }
        }

        return $next($request);
    }
}
```

### 4.2 CORS Configuration

**File** (`config/cors.php`):

```php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        env('APP_URL'),
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
```

### 4.3 Rate Limiting

**File** (`app/Http/Middleware/RateLimit.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;

class RateLimit
{
    public function handle($request, Closure $next)
    {
        $limiter = app(RateLimiter::class);

        // Check-in endpoint
        if ($request->is('org/*/attendance/checkin')) {
            if ($limiter->tooManyAttempts("checkin_{$request->user()->id}", 5)) {
                abort(429, 'Too many check-in attempts');
            }
            $limiter->hit("checkin_{$request->user()->id}", 60);
        }

        // Login endpoint
        if ($request->is('login') && $request->isMethod('post')) {
            if ($limiter->tooManyAttempts($request->ip(), 5)) {
                abort(429, 'Too many login attempts');
            }
            $limiter->hit($request->ip(), 60);
        }

        return $next($request);
    }
}
```

---

## PART 5: DEPLOYMENT STRATEGIES

### 5.1 Manual Deployment (SSH)

**Deploy Script** (`scripts/deploy.sh`):

```bash
#!/bin/bash

set -e

echo "🚀 Starting deployment..."

# Set variables
REPO_URL="https://github.com/yourorg/attendanceApp.git"
DEPLOY_PATH="/var/www/attendance-app"
BRANCH="main"

# Pull latest code
cd $DEPLOY_PATH
git fetch origin
git checkout $BRANCH
git pull origin $BRANCH

# Install dependencies
composer install --no-dev --optimize-autoloader
npm install --production
npm run build

# Set permissions
chown -R www-data:www-data .
chmod -R 775 storage bootstrap/cache

# Database migrations
php artisan migrate --force

# Cache config
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Queue restart
php artisan queue:restart

# Clear application cache
php artisan cache:clear

echo "✅ Deployment completed successfully"
```

### 5.2 GitHub Actions CI/CD

**File** (`.github/workflows/deploy.yml`):

```yaml
name: Deploy to Production

on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.1
          extensions: pdo_mysql, redis

      - name: Install Composer
        uses: composer/composer-action@v6

      - name: Install NPM dependencies
        run: npm ci

      - name: Build assets
        run: npm run build

      - name: Run tests
        run: php artisan test --env=testing

      - name: Deploy to server
        env:
          DEPLOY_KEY: ${{ secrets.DEPLOY_KEY }}
          DEPLOY_HOST: ${{ secrets.DEPLOY_HOST }}
          DEPLOY_USER: ${{ secrets.DEPLOY_USER }}
        run: |
          mkdir -p ~/.ssh
          echo "$DEPLOY_KEY" > ~/.ssh/deploy_key
          chmod 600 ~/.ssh/deploy_key
          ssh-keyscan -H $DEPLOY_HOST >> ~/.ssh/known_hosts
          ssh -i ~/.ssh/deploy_key $DEPLOY_USER@$DEPLOY_HOST "cd /var/www/attendance-app && bash scripts/deploy.sh"

      - name: Notify on Slack
        if: always()
        uses: slackapi/slack-github-action@v1
        with:
          webhook-url: ${{ secrets.SLACK_WEBHOOK }}
          payload: |
            {
              "text": "Deployment ${{ job.status }}",
              "blocks": [
                {
                  "type": "section",
                  "text": {
                    "type": "mrkdwn",
                    "text": "Deployment to production ${{ job.status }}\n<${{ github.server_url }}/${{ github.repository }}/actions/runs/${{ github.run_id }}|View run>"
                  }
                }
              ]
            }
```

### 5.3 AWS Lambda Deployment (Serverless - Optional)

**File** (`serverless.yml`):

```yaml
service: attendance-app

frameworkVersion: '3'

provider:
  name: aws
  runtime: provided.al2
  region: us-east-1
  httpApi:
    metrics: true

package:
  patterns:
    - '!node_modules/**'
    - '!vendor/**'
    - '!storage/**'

functions:
  web:
    handler: public/index.php
    layers:
      - arn:aws:lambda:${aws:region}:753240500470:layer:php-81:12
    events:
      - httpApi: ANY /
      - httpApi: ANY /{proxy+}
    timeout: 30
    environment:
      APP_ENV: production
      DB_HOST: !GetAtt Database.Endpoint.Address
      CACHE_DRIVER: redis

  queue:
    handler: artisan
    timeout: 60
    events:
      - schedule: rate(1 minute)
    environment:
      QUEUE_DRIVER: sqs

plugins:
  - serverless-plugin-tracing
```

---

## PART 6: MONITORING & LOGGING

### 6.1 Sentry Integration

**File** (`config/sentry.php`):

```php
return [
    'dsn' => env('SENTRY_LARAVEL_DSN'),

    'breadcrumbs' => [
        'logs' => true,
        'queries' => true,
        'query_bindings' => true,
        'user_interactions' => true,
    ],

    'tracing' => [
        'enabled' => true,
        'sample_rate' => env('SENTRY_TRACE_SAMPLE_RATE', 0.1),
    ],

    'send_default_pii' => false,

    'before_send' => null,
    'before_breadcrumb' => null,
];
```

### 6.2 Uptime Monitoring

**File** (Monitoring with cron):

```bash
# Check application health every 5 minutes
*/5 * * * * curl -s https://app.attendanceapp.com/health | grep -q "OK" || echo "Health check failed" | mail -s "Alert: Attendance App Down" admin@attendanceapp.com
```

### 6.3 Performance Monitoring

**File** (`config/telescope.php` - production disabled):

```php
'enabled' => env('TELESCOPE_ENABLED', false), // Disable in production for performance
```

---

## PART 7: PRODUCTION CHECKLIST

Before deploying to production:

```markdown
# Pre-Deployment Checklist

## Security
- [ ] All passwords rotated and stored in secrets manager
- [ ] SSL certificate installed and valid
- [ ] CORS configured correctly
- [ ] Rate limiting enabled
- [ ] Input validation on all endpoints
- [ ] CSRF protection enabled
- [ ] SQL injection prevented (Eloquent ORM)
- [ ] XSS protection enabled

## Performance
- [ ] Database indexes created
- [ ] Query optimization completed
- [ ] Redis caching configured
- [ ] Assets minified and compressed
- [ ] Lazy loading implemented for images
- [ ] CDN configured for static assets

## Testing
- [ ] All unit tests passing
- [ ] All feature tests passing
- [ ] Integration tests complete
- [ ] Load testing performed (1000+ concurrent)
- [ ] Security audit completed

## Monitoring
- [ ] Sentry configured
- [ ] Log aggregation setup
- [ ] Uptime monitoring enabled
- [ ] Performance APM setup
- [ ] Alerts configured

## Backup & Disaster Recovery
- [ ] Automated daily backups
- [ ] Restore procedure documented
- [ ] Database replication configured
- [ ] Disaster recovery plan

## Documentation
- [ ] Deployment guide written
- [ ] Rollback procedure documented
- [ ] Admin guide completed
- [ ] User guide completed
- [ ] API documentation published

## Go Live
- [ ] DNS configured
- [ ] SSL certificate valid
- [ ] Monitoring alerts active
- [ ] Support team ready
- [ ] Communication plan ready
```

---

This concludes the configuration and deployment guide. Refer to 09-DEVELOPMENT-ROADMAP.md for the implementation timeline.
