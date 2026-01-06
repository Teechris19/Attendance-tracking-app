# 08 - SAAS FOUNDATION & PRICING

## Overview

SaaS infrastructure for scalable subscription tiers:
1. **Subscription Plans** (Free / Pro / Enterprise)
2. **Usage Limits** (Users, groups, API calls)
3. **Feature Flags** (Control feature access per tier)
4. **Manual Billing** (MVP: Admin dashboard)
5. **Stripe Integration** (Phase 2)
6. **Usage Tracking & Alerts**

---

## Subscription Plans

| Feature | Free | Pro | Enterprise |
|---------|------|-----|------------|
| Max Users | 50 | 200 | Unlimited |
| Max Groups | 10 | 50 | Unlimited |
| Attendance Records | 10,000/month | 100,000/month | Unlimited |
| Reports & Exports | CSV | CSV + Excel + PDF | All + Custom |
| API Access | No | Yes (1000/day) | Yes (Unlimited) |
| Support | Email | Email + Chat | Dedicated |
| Custom Branding | No | Yes | Yes |
| SSO (SAML/OAuth) | No | No | Yes |
| Price (Annual) | Free | $99 | Custom Quote |

---

## Database: Subscription Tables

**File** (`database/migrations/xxxx_create_subscription_tables.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSubscriptionTables extends Migration
{
    public function up()
    {
        // Subscription plans
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // 'free', 'pro', 'enterprise'
            $table->string('display_name'); // 'Free', 'Pro', 'Enterprise'
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_annual', 10, 2)->default(0);
            $table->integer('max_users')->default(50);
            $table->integer('max_groups')->default(10);
            $table->integer('max_attendance_records')->default(10000); // Per month
            $table->integer('api_calls_daily')->default(0); // 0 = no API access
            $table->json('features')->nullable(); // JSON array of features
            $table->boolean('is_active')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Organization subscriptions
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->foreignId('plan_id')->constrained('subscription_plans');
            $table->enum('billing_cycle', ['monthly', 'annual'])->default('annual');
            $table->enum('status', ['active', 'inactive', 'cancelled', 'expired'])->default('active');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->decimal('current_price', 10, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('organization_id');
            $table->index('status');
        });

        // Usage tracking
        Schema::create('subscription_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->string('metric'); // 'users', 'groups', 'attendance_records', 'api_calls'
            $table->integer('usage')->default(0);
            $table->integer('limit')->default(0);
            $table->date('period_date'); // Which month/day
            $table->timestamps();
            
            $table->unique(['organization_id', 'metric', 'period_date']);
            $table->index('organization_id');
            $table->index('period_date');
        });

        // Invoices (manual for now, auto later with Stripe)
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->string('invoice_number')->unique();
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('stripe_invoice_id')->nullable();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index('organization_id');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscription_usage');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
}
```

---

## Model: SubscriptionPlan

**File** (`app/Models/SubscriptionPlan.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'price_monthly',
        'price_annual',
        'max_users',
        'max_groups',
        'max_attendance_records',
        'api_calls_daily',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function hasFeature($feature): bool
    {
        return in_array($feature, $this->features ?? []);
    }

    public function getPrice($cycle = 'annual'): float
    {
        return $cycle === 'monthly' ? $this->price_monthly : $this->price_annual;
    }
}
```

---

## Model: Subscription

**File** (`app/Models/Subscription.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'plan_id',
        'billing_cycle',
        'status',
        'started_at',
        'expires_at',
        'stripe_subscription_id',
        'current_price',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function usage()
    {
        return $this->hasMany(SubscriptionUsage::class, 'organization_id', 'organization_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'organization_id', 'organization_id');
    }

    // Helpers
    public function isActive(): bool
    {
        return $this->status === 'active' && (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function daysUntilExpiry(): ?int
    {
        if (!$this->expires_at) {
            return null;
        }
        return now()->diffInDays($this->expires_at, false);
    }

    public function getUsage($metric): int
    {
        return SubscriptionUsage::where([
            ['organization_id', $this->organization_id],
            ['metric', $metric],
            ['period_date', today()],
        ])->first()?->usage ?? 0;
    }

    public function getLimit($metric): int
    {
        return match ($metric) {
            'users' => $this->plan->max_users,
            'groups' => $this->plan->max_groups,
            'attendance_records' => $this->plan->max_attendance_records,
            'api_calls' => $this->plan->api_calls_daily,
            default => 0,
        };
    }

    public function hasReachedLimit($metric): bool
    {
        return $this->getUsage($metric) >= $this->getLimit($metric);
    }

    public function canUseFeature($feature): bool
    {
        return $this->plan->hasFeature($feature);
    }
}
```

---

## Service: SubscriptionService

**File** (`app/Services/SubscriptionService.php`):

```php
<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUsage;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Create/upgrade subscription
     */
    public function changeSubscription(
        Organization $org,
        SubscriptionPlan $plan
    ): Subscription {
        // Cancel existing subscription
        if ($org->subscription?->isActive()) {
            $org->subscription->update(['status' => 'cancelled']);
        }

        // Create new subscription
        $subscription = Subscription::create([
            'organization_id' => $org->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'annual',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addYear(),
            'current_price' => $plan->price_annual,
        ]);

        return $subscription;
    }

    /**
     * Track usage
     */
    public function recordUsage(Organization $org, string $metric, int $amount = 1): void
    {
        $today = today();

        SubscriptionUsage::updateOrCreate(
            [
                'organization_id' => $org->id,
                'metric' => $metric,
                'period_date' => $today,
            ],
            [
                'usage' => \DB::raw("usage + {$amount}"),
                'limit' => $org->subscription?->getLimit($metric) ?? 0,
            ]
        );
    }

    /**
     * Check if org can add user
     */
    public function canAddUser(Organization $org): bool
    {
        $subscription = $org->subscription;

        if (!$subscription || !$subscription->isActive()) {
            // Free users get max 50
            return $org->users()->count() < 50;
        }

        return !$subscription->hasReachedLimit('users');
    }

    /**
     * Check if org can add group
     */
    public function canAddGroup(Organization $org): bool
    {
        $subscription = $org->subscription;

        if (!$subscription || !$subscription->isActive()) {
            // Free users get max 10
            return $org->groups()->count() < 10;
        }

        return !$subscription->hasReachedLimit('groups');
    }

    /**
     * Check API access
     */
    public function hasApiAccess(Organization $org): bool
    {
        $subscription = $org->subscription;

        if (!$subscription || !$subscription->isActive()) {
            return false; // Free tier no API
        }

        return $subscription->canUseFeature('api_access');
    }

    /**
     * Get remaining API calls for today
     */
    public function getRemainingApiCalls(Organization $org): int
    {
        $subscription = $org->subscription;

        if (!$subscription || !$subscription->isActive()) {
            return 0;
        }

        $limit = $subscription->getLimit('api_calls');
        $used = $subscription->getUsage('api_calls');

        return max(0, $limit - $used);
    }

    /**
     * Create manual invoice (MVP billing)
     */
    public function createInvoice(
        Organization $org,
        float $amount,
        string $description = null
    ) {
        $invoice_number = 'INV-' . date('Ym') . '-' . str_pad(
            \App\Models\Invoice::whereMonth('issue_date', today())->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        return \App\Models\Invoice::create([
            'organization_id' => $org->id,
            'invoice_number' => $invoice_number,
            'amount' => $amount,
            'issue_date' => today(),
            'due_date' => today()->addDays(30),
            'notes' => $description,
        ]);
    }

    /**
     * Downgrade to free tier
     */
    public function downgradeToFree(Organization $org): void
    {
        if ($org->subscription) {
            $org->subscription->update(['status' => 'inactive']);
        }
    }
}
```

---

## Middleware: Check Subscription Limits

**File** (`app/Http/Middleware/CheckSubscriptionLimits.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SubscriptionService;

class CheckSubscriptionLimits
{
    public function handle(Request $request, Closure $next)
    {
        $org = $request->organization ?? auth()->user()->org();

        if (!$org) {
            return $next($request);
        }

        // Check API access if API route
        if ($request->is('api/*')) {
            $service = new SubscriptionService();
            if (!$service->hasApiAccess($org)) {
                return response()->json([
                    'message' => 'API access not available on your plan',
                ], 403);
            }

            // Check daily API limit
            $remaining = $service->getRemainingApiCalls($org);
            if ($remaining <= 0) {
                return response()->json([
                    'message' => 'Daily API limit reached. Reset at midnight UTC.',
                ], 429);
            }

            // Record API call
            $service->recordUsage($org, 'api_calls');
        }

        return $next($request);
    }
}
```

---

## Livewire Component: Subscription Management

**File** (`app/Livewire/Settings/SubscriptionManager.php`):

```php
<?php

namespace App\Livewire\Settings;

use Livewire\Component;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;

class SubscriptionManager extends Component
{
    public $organization;
    public $plans = [];
    public $current_subscription;
    public $selected_plan = null;

    public function mount($org)
    {
        $this->organization = $org;
        $this->loadData();
    }

    public function loadData()
    {
        $this->plans = SubscriptionPlan::where('is_active', 1)
            ->orderBy('sort_order')
            ->get();

        $this->current_subscription = $this->organization->subscription;
    }

    public function selectPlan($plan_id)
    {
        $plan = SubscriptionPlan::find($plan_id);
        $service = new SubscriptionService();

        try {
            $service->changeSubscription($this->organization, $plan);
            $this->dispatch('notify', message: "Plan updated to {$plan->display_name}");
            $this->loadData();

        } catch (\Exception $e) {
            $this->addError('subscription', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.settings.subscription-manager');
    }
}
```

**Blade View** (`resources/views/livewire/settings/subscription-manager.blade.php`):

```blade
<div class="p-6">
    <h2 class="text-2xl font-bold mb-6">Subscription & Billing</h2>

    <!-- Current Plan -->
    @if ($current_subscription)
        <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg mb-6">
            <p class="text-sm text-gray-600">Current Plan</p>
            <p class="text-2xl font-bold text-blue-600">{{ $current_subscription->plan->display_name }}</p>
            <p class="text-sm text-gray-600 mt-2">
                Expires: {{ $current_subscription->expires_at?->format('M d, Y') ?? 'Never' }}
            </p>
            @if ($current_subscription->isExpired())
                <span class="mt-2 inline-block px-3 py-1 bg-red-100 text-red-800 rounded text-sm">Expired</span>
            @endif
        </div>
    @endif

    <!-- Usage Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-lg shadow">
            <p class="text-sm text-gray-600">Users</p>
            <p class="text-2xl font-bold">
                {{ $organization->users()->count() }} / 
                <span class="text-lg text-gray-500">{{ $current_subscription?->plan->max_users ?? 50 }}</span>
            </p>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <p class="text-sm text-gray-600">Groups</p>
            <p class="text-2xl font-bold">
                {{ $organization->groups()->count() }} / 
                <span class="text-lg text-gray-500">{{ $current_subscription?->plan->max_groups ?? 10 }}</span>
            </p>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <p class="text-sm text-gray-600">API Access</p>
            <p class="text-2xl font-bold">
                {{ $current_subscription && $current_subscription->canUseFeature('api_access') ? '✓ Yes' : '✗ No' }}
            </p>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <p class="text-sm text-gray-600">Custom Branding</p>
            <p class="text-2xl font-bold">
                {{ $current_subscription && $current_subscription->canUseFeature('custom_branding') ? '✓ Yes' : '✗ No' }}
            </p>
        </div>
    </div>

    <!-- Available Plans -->
    <h3 class="text-xl font-bold mb-4">Available Plans</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach ($plans as $plan)
            <div class="bg-white p-6 rounded-lg shadow border-2 {{ $current_subscription?->plan_id === $plan->id ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}">
                <h4 class="text-xl font-bold mb-2">{{ $plan->display_name }}</h4>
                
                @if ($plan->price_annual > 0)
                    <p class="text-3xl font-bold text-blue-600 mb-4">
                        ${{ number_format($plan->price_annual, 2) }}
                        <span class="text-sm text-gray-600">/year</span>
                    </p>
                @else
                    <p class="text-3xl font-bold text-green-600 mb-4">FREE</p>
                @endif

                <ul class="space-y-2 text-sm mb-6">
                    <li class="flex items-center">
                        <svg class="w-4 h-4 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        {{ $plan->max_users }} Users
                    </li>
                    <li class="flex items-center">
                        <svg class="w-4 h-4 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        {{ $plan->max_groups }} Groups
                    </li>
                    @if ($plan->hasFeature('api_access'))
                        <li class="flex items-center">
                            <svg class="w-4 h-4 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            API Access
                        </li>
                    @endif
                </ul>

                @if ($current_subscription?->plan_id === $plan->id)
                    <button class="w-full bg-blue-600 text-white py-2 rounded-lg font-semibold">
                        ✓ Current Plan
                    </button>
                @else
                    <button 
                        wire:click="selectPlan({{ $plan->id }})"
                        class="w-full bg-gray-200 text-gray-800 py-2 rounded-lg font-semibold hover:bg-gray-300"
                    >
                        Select Plan
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
```

---

## Seeding Plans

**File** (`database/seeders/SubscriptionPlanSeeder.php`):

```php
<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run()
    {
        SubscriptionPlan::create([
            'name' => 'free',
            'display_name' => 'Free',
            'description' => 'Perfect for getting started',
            'price_monthly' => 0,
            'price_annual' => 0,
            'max_users' => 50,
            'max_groups' => 10,
            'max_attendance_records' => 10000,
            'api_calls_daily' => 0,
            'features' => ['basic_reporting', 'csv_export'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        SubscriptionPlan::create([
            'name' => 'pro',
            'display_name' => 'Pro',
            'description' => 'For growing organizations',
            'price_monthly' => 9.99,
            'price_annual' => 99,
            'max_users' => 200,
            'max_groups' => 50,
            'max_attendance_records' => 100000,
            'api_calls_daily' => 1000,
            'features' => ['basic_reporting', 'csv_export', 'excel_export', 'api_access', 'custom_branding'],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        SubscriptionPlan::create([
            'name' => 'enterprise',
            'display_name' => 'Enterprise',
            'description' => 'For large enterprises',
            'price_monthly' => null,
            'price_annual' => null,
            'max_users' => 99999,
            'max_groups' => 99999,
            'max_attendance_records' => 99999999,
            'api_calls_daily' => 99999,
            'features' => ['basic_reporting', 'csv_export', 'excel_export', 'pdf_export', 'api_access', 'custom_branding', 'sso', 'advanced_analytics'],
            'is_active' => true,
            'sort_order' => 3,
        ]);
    }
}
```

---

## Testing

**File** (`tests/Feature/SubscriptionTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    public function test_can_create_subscription()
    {
        $org = Organization::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        $service = new SubscriptionService();
        $subscription = $service->changeSubscription($org, $plan);

        $this->assertTrue($subscription->isActive());
    }

    public function test_can_check_user_limit()
    {
        $org = Organization::factory()->create();
        $plan = SubscriptionPlan::factory()->create(['max_users' => 5]);

        $service = new SubscriptionService();
        $service->changeSubscription($org, $plan);

        // Add 5 users (at limit)
        for ($i = 0; $i < 5; $i++) {
            $org->users()->attach(\App\Models\User::factory()->create());
        }

        $this->assertFalse($service->canAddUser($org));
    }
}
```

---

**Next**: See 08-DEVELOPMENT-ROADMAP.md for implementation timeline and milestones.
