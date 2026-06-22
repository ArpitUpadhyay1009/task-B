# Task B — Laravel Package: User Discounts

## Overview

A reusable Laravel package for user-level discounts with deterministic stacking,
usage caps, audit logging, and full concurrency safety.

## Tech Stack

- Laravel 13
- MySQL
- PHPUnit

## Package Details

- **Package name:** `arpit/user-discounts`
- **Version:** 1.0.0
- **Namespace:** `Arpit\UserDiscounts`

## Requirements

- PHP 8.1+
- Laravel 10/11/12/13
- MySQL

## Setup Instructions

### 1. Clone the repository

```bash
git clone <your-repo-url>
cd task-B
```

### 2. Install dependencies

```bash
composer install
```

### 3. Environment setup

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure your `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_b
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Run migrations

```bash
php artisan migrate
```

---

## Package Usage

### Available Functions

#### assign — Give a discount to a user

```php
use Arpit\UserDiscounts\Services\DiscountService;

$service = new DiscountService();
$service->assign($userId, $discountId);
```

#### revoke — Take a discount away from a user

```php
$service->revoke($userId, $discountId);
```

#### eligibleFor — Get all valid discounts for a user

```php
$discounts = $service->eligibleFor($userId);
```

Returns only active, non-expired, non-revoked discounts within usage cap.

#### apply — Apply all eligible discounts to a price

```php
$result = $service->apply($userId, 1000.00);

// Returns:
// [
//     'original_amount' => 1000.00,
//     'final_amount'    => 800.00,
//     'total_discount'  => 20.00,
//     'audits'          => [...],
// ]
```

---

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=user-discounts-config
```

Config options in `config/user-discounts.php`:

```php
return [
    'stacking_order'     => 'desc',   // 'asc' or 'desc' — order discounts are applied
    'max_percentage_cap' => 80,        // Maximum total discount % allowed
    'rounding'           => 'round',   // 'round', 'floor', or 'ceil'
    'decimal_places'     => 2,         // Decimal places for rounding
];
```

---

## Events

| Event              | Fired When           |
| ------------------ | -------------------- |
| `DiscountAssigned` | `assign()` is called |
| `DiscountRevoked`  | `revoke()` is called |
| `DiscountApplied`  | `apply()` is called  |

Listen to events in your `EventServiceProvider`:

```php
use Arpit\UserDiscounts\Events\DiscountApplied;

Event::listen(DiscountApplied::class, function ($event) {
    // $event->userId
    // $event->originalAmount
    // $event->finalAmount
    // $event->audits
});
```

---

## Running Unit Tests

### Setup test database

Create a MySQL database called `task_b_test`, then update `phpunit.xml`:

```xml
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_DATABASE" value="task_b_test"/>
```

### Run tests

```bash
php artisan test packages/arpit/user-discounts/tests/DiscountServiceTest.php
```

### Expected output

PASS Arpit\UserDiscounts\Tests\DiscountServiceTest

✓ assign gives discount to user

✓ eligible for returns active non expired discounts

✓ apply applies discount and creates audit

✓ revoked discount not applied

✓ usage cap is enforced

✓ max percentage cap is respected
Tests: 6 passed (14 assertions)

---

## Architecture Decisions

### Package Structure

The package follows standard Laravel package conventions with PSR-4 autoloading,
a dedicated ServiceProvider, published config, and auto-discovered migrations.

### Discount Application

Discounts are applied sequentially in the configured stacking order (desc by default,
largest first). Each discount is applied to the remaining amount after the previous
discount, not the original amount. This ensures deterministic and predictable results.

### Concurrency Safety

The `apply()` function wraps everything in a DB transaction and uses `lockForUpdate()`
on the `user_discounts` row before incrementing usage count. This prevents two
simultaneous requests from double-incrementing the usage counter.

### Idempotency

`assign()` uses `firstOrCreate` so assigning the same discount twice is a no-op.
Eligibility checks happen before application, so already-maxed discounts are
automatically excluded.

### Audit Trail

Every discount application creates a `discount_audits` record storing the original
amount, final amount, and percentage applied — giving a complete history of all
discount usage per user.
