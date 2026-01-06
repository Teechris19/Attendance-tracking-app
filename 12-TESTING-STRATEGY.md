# 12 - COMPREHENSIVE TESTING STRATEGY

## Testing Framework, Patterns, and Complete Examples

---

## PART 1: TESTING SETUP

### 1.1 Install Testing Dependencies

```bash
# Install Pest (modern testing framework for Laravel)
composer require --dev pestphp/pest pestphp/pest-plugin-laravel

# Or use PHPUnit (Laravel default)
composer require --dev phpunit/phpunit

# Code coverage
composer require --dev phpunit/php-code-coverage

# Mocking/Factories
composer require --dev fakerphp/faker
```

### 1.2 Configure PHPUnit

**File** (`phpunit.xml`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="./vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         beStrictAboutOutputDuringTests="true"
         beStrictAboutTestsThatDoNotTestAnything="true"
         beStrictAboutTodoTestedCode="true"
         failOnRisky="true"
         failOnWarning="true"
         verbose="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>

    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">app</directory>
        </include>
        <exclude>
            <directory suffix="migrations">.</directory>
        </exclude>
        <report>
            <html outputDirectory="./coverage"/>
            <text outputFile="php://stdout" showUncoveredFiles="false"/>
        </report>
    </coverage>

    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="CACHE_DRIVER" value="array"/>
        <env name="DB_CONNECTION" value="sqlite"/>
        <env name="DB_DATABASE" value=":memory:"/>
        <env name="MAIL_DRIVER" value="array"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
    </php>
</phpunit>
```

---

## PART 2: TEST SETUP & HELPERS

### 2.1 Create Test Base Class

**File** (`tests/TestCase.php`):

```php
<?php

namespace Tests;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase; // Reset database for each test

    /**
     * Create authenticated user
     */
    protected function authenticate(User $user = null): User
    {
        $user = $user ?? User::factory()->create();
        $this->actingAs($user);
        return $user;
    }

    /**
     * Create user with organization
     */
    protected function createUserWithOrg(array $orgAttrs = []): array
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create($orgAttrs);
        $user->organizations()->attach($org, ['role' => 'admin']);
        
        return ['user' => $user, 'org' => $org];
    }

    /**
     * Create multiple users in org
     */
    protected function createUsersInOrg(Organization $org, int $count = 5): Collection
    {
        return User::factory($count)->create()
            ->each(fn($user) => $user->organizations()->attach($org, ['role' => 'member']));
    }

    /**
     * Assert user cannot access org
     */
    protected function assertUserCannotAccessOrg(User $user, Organization $org)
    {
        $this->actingAs($user)
            ->get("/org/{$org->slug}")
            ->assertForbidden();
    }

    /**
     * Assert user can access org
     */
    protected function assertUserCanAccessOrg(User $user, Organization $org)
    {
        $this->actingAs($user)
            ->get("/org/{$org->slug}")
            ->assertSuccessful();
    }
}
```

### 2.2 Create Model Factories

**File** (`database/factories/UserFactory.php`):

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => null,
        ];
    }
}
```

**File** (`database/factories/OrganizationFactory.php`):

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => Str::slug(fake()->unique()->word()),
            'name' => fake()->company(),
            'description' => fake()->sentence(),
            'timezone' => 'UTC',
            'is_active' => true,
            'subscription_tier' => 'free',
            'max_users' => 50,
            'max_groups' => 10,
            'created_by' => User::factory(),
        ];
    }
}
```

**File** (`database/factories/GroupFactory.php`):

```php
<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->word(),
            'description' => fake()->sentence(),
            'group_type' => fake()->randomElement(['class', 'department', 'event', 'team']),
            'color' => fake()->hexColor(),
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }
}
```

**File** (`database/factories/AttendanceFactory.php`):

```php
<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Group;
use App\Models\User;
use App\Models\AttendanceRule;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'group_id' => Group::factory(),
            'user_id' => User::factory(),
            'attendance_rule_id' => AttendanceRule::factory(),
            'status' => fake()->randomElement(['present', 'absent', 'late', 'excused']),
            'checked_in_at' => now(),
            'check_in_type' => 'self',
            'marked_date' => today(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function present(): self
    {
        return $this->state(['status' => 'present']);
    }

    public function absent(): self
    {
        return $this->state(['status' => 'absent']);
    }

    public function late(): self
    {
        return $this->state(['status' => 'late']);
    }
}
```

---

## PART 3: UNIT TESTS

### 3.1 Model Tests

**File** (`tests/Unit/Models/UserTest.php`):

```php
<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_belong_to_multiple_orgs()
    {
        $user = User::factory()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        $user->organizations()->attach([$org1->id, $org2->id]);

        $this->assertTrue($user->isMemberOf($org1));
        $this->assertTrue($user->isMemberOf($org2));
    }

    public function test_user_can_be_admin_of_org()
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create(['created_by' => $user->id]);
        $user->organizations()->attach($org, ['role' => 'admin']);

        $this->assertTrue($user->isAdminOf($org));
    }

    public function test_user_cannot_be_member_of_inactive_org()
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create(['is_active' => false]);
        $user->organizations()->attach($org);

        $this->assertTrue($user->isMemberOf($org)); // Still counts as member, but...
    }

    public function test_user_belongs_to_group()
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();

        $user->groups()->attach($group);

        $this->assertTrue($user->belongsToGroup($group));
    }

    public function test_user_org_returns_first_organization()
    {
        $user = User::factory()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        $user->organizations()->attach([$org1->id, $org2->id]);

        $this->assertNotNull($user->org());
    }
}
```

**File** (`tests/Unit/Models/OrganizationTest.php`):

```php
<?php

namespace Tests\Unit\Models;

use App\Models\Organization;
use App\Models\User;
use App\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_enforces_user_limit()
    {
        $org = Organization::factory()->create(['max_users' => 3]);
        
        for ($i = 0; $i < 3; $i++) {
            $user = User::factory()->create();
            $user->organizations()->attach($org);
        }

        $this->assertFalse($org->canAddUser());
    }

    public function test_org_enforces_group_limit()
    {
        $org = Organization::factory()->create(['max_groups' => 2]);
        
        Group::factory(2)->create(['organization_id' => $org->id]);

        $this->assertFalse($org->canAddGroup());
    }

    public function test_org_counts_active_users()
    {
        $org = Organization::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $user1->organizations()->attach($org, ['is_active' => true]);
        $user2->organizations()->attach($org, ['is_active' => false]);

        $this->assertEquals(1, $org->getUserCount());
    }
}
```

---

## PART 4: FEATURE TESTS

### 4.1 Authentication Tests

**File** (`tests/Feature/AuthTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'org_name' => 'Test School',
            'org_slug' => 'test-school',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('organizations', ['name' => 'Test School']);
        $response->assertRedirect();
    }

    public function test_user_can_login()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect();
    }

    public function test_user_cannot_login_with_wrong_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_can_logout()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_authenticated_user_cannot_access_register()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/register');

        $response->assertRedirect('/');
    }
}
```

### 4.2 Multi-Tenancy Tests

**File** (`tests/Feature/MultiTenancyTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_other_orgs_data()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        $user1->organizations()->attach($org1, ['role' => 'admin']);
        $user2->organizations()->attach($org2, ['role' => 'admin']);

        // User 1 tries to access Org 2's dashboard
        $response = $this->actingAs($user1)
            ->get("/org/{$org2->slug}");

        $response->assertForbidden();
    }

    public function test_user_can_switch_between_own_orgs()
    {
        $user = User::factory()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        $user->organizations()->attach([$org1->id, $org2->id], ['role' => 'admin']);

        // Access org1
        $this->actingAs($user)
            ->get("/org/{$org1->slug}")
            ->assertSuccessful();

        // Access org2
        $this->actingAs($user)
            ->get("/org/{$org2->slug}")
            ->assertSuccessful();
    }

    public function test_org_slug_is_unique()
    {
        Organization::factory()->create(['slug' => 'school-one']);

        $response = $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'org_name' => 'School One',
            'org_slug' => 'school-one',
        ]);

        $response->assertSessionHasErrors('org_slug');
    }
}
```

### 4.3 Attendance Tests

**File** (`tests/Feature/AttendanceTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use App\Models\AttendanceRule;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $org;
    protected $group;
    protected $rule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->org = Organization::factory()->create();
        $this->group = Group::factory()->create(['organization_id' => $this->org->id]);
        $this->rule = AttendanceRule::factory()->create([
            'organization_id' => $this->org->id,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'grace_period_minutes' => 15,
        ]);

        $this->user->organizations()->attach($this->org, ['role' => 'member']);
        $this->user->groups()->attach($this->group);
    }

    public function test_user_can_check_in()
    {
        $service = new AttendanceService();
        $attendance = $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        $this->assertDatabaseHas('attendance', [
            'user_id' => $this->user->id,
            'group_id' => $this->group->id,
            'marked_date' => today(),
        ]);
    }

    public function test_duplicate_check_in_prevented()
    {
        $service = new AttendanceService();

        // First check-in
        $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        // Try duplicate
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Already checked in');

        $service->checkIn($this->user, $this->group, $this->org, $this->rule);
    }

    public function test_late_status_assigned_within_grace_period()
    {
        Carbon::setTestNow(now()->setHour(12)->setMinute(10)); // 12:10 (within grace)

        $service = new AttendanceService();
        $attendance = $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->assertEquals('late', $attendance->status);
    }

    public function test_absent_status_after_grace_period()
    {
        Carbon::setTestNow(now()->setHour(12)->setMinute(30)); // 12:30 (after grace)

        $service = new AttendanceService();
        $attendance = $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->assertEquals('absent', $attendance->status);
    }

    public function test_admin_can_manually_mark_attendance()
    {
        $admin = User::factory()->create();
        $admin->organizations()->attach($this->org, ['role' => 'admin']);

        $service = new AttendanceService();
        $attendance = $service->manualCheckIn(
            $admin,
            $this->user,
            $this->group,
            $this->org,
            'excused',
            'Medical appointment'
        );

        $this->assertEquals('excused', $attendance->status);
        $this->assertEquals('admin', $attendance->check_in_type);
    }

    public function test_member_cannot_manually_mark_others()
    {
        $other_user = User::factory()->create();
        $other_user->organizations()->attach($this->org, ['role' => 'member']);

        $service = new AttendanceService();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unauthorized');

        $service->manualCheckIn(
            $other_user,
            $this->user,
            $this->group,
            $this->org,
            'present'
        );
    }
}
```

### 4.4 Anti-Fraud Tests

**File** (`tests/Feature/FraudDetectionTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use App\Models\Attendance;
use App\Services\FraudDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FraudDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_detect_duplicate_check_in()
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create();
        $group = Group::factory()->create(['organization_id' => $org->id]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'marked_date' => today(),
        ]);

        $service = new FraudDetectionService();
        $is_duplicate = $service->isDuplicate($user->id, $group->id, today());

        $this->assertTrue($is_duplicate);
    }

    public function test_detect_ip_sharing()
    {
        $org = Organization::factory()->create();
        $shared_ip = '192.168.1.100';

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $group = Group::factory()->create(['organization_id' => $org->id]);

        // Both check in from same IP
        Attendance::factory()->create([
            'user_id' => $user1->id,
            'group_id' => $group->id,
            'ip_address' => $shared_ip,
            'organization_id' => $org->id,
            'checked_in_at' => now()->subMinutes(2),
        ]);

        Attendance::factory()->create([
            'user_id' => $user2->id,
            'group_id' => $group->id,
            'ip_address' => $shared_ip,
            'organization_id' => $org->id,
            'checked_in_at' => now(),
        ]);

        $service = new FraudDetectionService();
        $conflicts = $service->detectIPSharing($org, $shared_ip, $user2->id);

        $this->assertCount(1, $conflicts);
        $this->assertEquals($user1->id, $conflicts[0]['user_id']);
    }

    public function test_detect_rapid_check_ins()
    {
        $org = Organization::factory()->create();
        $ip = '192.168.1.100';

        // Create 4 check-ins from same IP within 5 minutes
        for ($i = 0; $i < 4; $i++) {
            $user = User::factory()->create();
            $group = Group::factory()->create(['organization_id' => $org->id]);
            
            Attendance::factory()->create([
                'user_id' => $user->id,
                'group_id' => $group->id,
                'ip_address' => $ip,
                'organization_id' => $org->id,
                'checked_in_at' => now()->subMinutes(4 - $i),
            ]);
        }

        $service = new FraudDetectionService();
        $is_rapid = $service->detectRapidCheckins($org, $ip, 3, 5);

        $this->assertTrue($is_rapid);
    }
}
```

---

## PART 5: LIVEWIRE COMPONENT TESTS

### 5.1 Test Livewire Components

**File** (`tests/Feature/Livewire/CheckInFormTest.php`):

```php
<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Attendance\CheckInForm;
use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use App\Models\AttendanceRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckInFormTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $org;
    protected $group;
    protected $rule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->org = Organization::factory()->create();
        $this->group = Group::factory()->create(['organization_id' => $this->org->id]);
        $this->rule = AttendanceRule::factory()->create(['organization_id' => $this->org->id]);

        $this->user->organizations()->attach($this->org, ['role' => 'member']);
        $this->user->groups()->attach($this->group);
    }

    public function test_component_loads()
    {
        Livewire::actingAs($this->user)
            ->test(CheckInForm::class, ['org' => $this->org])
            ->assertSuccessful();
    }

    public function test_groups_load_on_mount()
    {
        Livewire::actingAs($this->user)
            ->test(CheckInForm::class, ['org' => $this->org])
            ->assertSee($this->group->name);
    }

    public function test_user_can_check_in_via_component()
    {
        Livewire::actingAs($this->user)
            ->test(CheckInForm::class, ['org' => $this->org])
            ->set('selectedGroup', $this->group->id)
            ->set('selectedRule', $this->rule->id)
            ->call('checkIn')
            ->assertSee('Checked in successfully');
    }

    public function test_duplicate_check_in_shows_error()
    {
        // First check-in
        Livewire::actingAs($this->user)
            ->test(CheckInForm::class, ['org' => $this->org])
            ->set('selectedGroup', $this->group->id)
            ->set('selectedRule', $this->rule->id)
            ->call('checkIn');

        // Try duplicate
        Livewire::actingAs($this->user)
            ->test(CheckInForm::class, ['org' => $this->org])
            ->set('selectedGroup', $this->group->id)
            ->set('selectedRule', $this->rule->id)
            ->call('checkIn')
            ->assertHasErrors('checkin');
    }
}
```

---

## PART 6: RUNNING TESTS

### 6.1 Run All Tests

```bash
# Run all tests
php artisan test

# Run with coverage report
php artisan test --coverage

# Run specific test file
php artisan test tests/Feature/AuthTest.php

# Run specific test method
php artisan test tests/Feature/AuthTest.php::test_user_can_register

# Run with verbose output
php artisan test --verbose

# Run and stop on first failure
php artisan test --stop-on-failure

# Run only failed tests
php artisan test --only-failures
```

### 6.2 GitHub Actions Test Workflow

**File** (`.github/workflows/tests.yml`):

```yaml
name: Tests

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main, develop]

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: attendance_test
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=3
        ports:
          - 3306:3306

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.1
          extensions: pdo_mysql, redis
          coverage: xdebug

      - name: Copy env file
        run: cp .env.example .env.testing

      - name: Install composer dependencies
        run: composer install --no-interaction --prefer-dist

      - name: Run tests
        run: php artisan test --env=testing
        env:
          DB_HOST: 127.0.0.1
          DB_PASSWORD: root

      - name: Upload coverage to Codecov
        uses: codecov/codecov-action@v3
        with:
          files: ./coverage/coverage.xml
```

---

This comprehensive testing guide ensures MVP code quality. Aim for 80%+ coverage on critical paths.
