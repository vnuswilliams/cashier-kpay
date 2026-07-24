# Contributing to CashierKPay

Thank you for considering contributing to CashierKPay! This document will guide you through the process.

## Code of Conduct

By participating in this project, you agree to maintain a respectful and inclusive environment for everyone.

## How to Contribute

### Reporting Bugs

If you find a bug, please open an issue on GitHub with:

- A clear and descriptive title
- Steps to reproduce the issue
- Expected behavior vs actual behavior
- Your environment (PHP version, Laravel version, OS)
- Any relevant error messages or logs

### Suggesting Features

Feature suggestions are welcome! Please open an issue with:

- A clear description of the feature
- Why it would be useful
- Possible implementation approach

### Pull Requests

1. **Fork the repository**
2. **Create a feature branch** from `main`:
   ```bash
   git checkout -b feature/your-feature-name
   ```
3. **Make your changes**
4. **Write or update tests** for your changes
5. **Run the test suite** to ensure nothing is broken:
   ```bash
   composer test
   ```
6. **Commit your changes** with a descriptive message:
   ```bash
   git commit -m "Add: description of your feature"
   ```
7. **Push to your fork**:
   ```bash
   git push origin feature/your-feature-name
   ```
8. **Open a Pull Request** on GitHub

## Development Setup

### Prerequisites

- PHP 8.2 or higher
- Composer
- Laravel 11, 12, or 13 (for testing)

### Installation

```bash
# Clone your fork
git clone https://github.com/your-username/cashier-kpay.git

# Install dependencies
composer install

# Run tests
composer test
```

## Coding Standards

### PSR-12

This project follows the PSR-12 coding standard. Please ensure your code adheres to it.

### PHPStan

We use PHPStan for static analysis. Run it with:

```bash
./vendor/bin/phpstan analyse
```

### Laravel Pint

Code formatting is handled by Laravel Pint:

```bash
./vendor/bin/pint
```

## Testing

We use [Pest](https://pestphp.com/) for testing. All new features and bug fixes should include tests.

### Running Tests

```bash
# Run all tests
composer test

# Run specific test file
./vendor/bin/pest tests/Unit/SubscriptionTest.php

# Run with coverage
./vendor/bin/pest --coverage
```

### Writing Tests

- Place unit tests in `tests/Unit/`
- Place feature tests in `tests/Feature/`
- Use descriptive test names with `it()` or `test()`
- Follow the existing test patterns

Example:

```php
<?php

use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('can subscribe to a plan', function () {
    $subscriber = FakeSubscriber::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);

    expect($subscription)->toBeInstanceOf(\VnusWilliams\CashierKPay\Models\Subscription::class)
        ->and($subscription->plan_id)->toBe($plan->id);
});
```

## Documentation

- Update the README.md if your changes affect public API
- Add PHPDoc blocks to all public methods
- Keep inline comments minimal and meaningful

## Commit Messages

Use clear, descriptive commit messages following this format:

- `Add:` for new features
- `Fix:` for bug fixes
- `Update:` for improvements to existing features
- `Remove:` for removing functionality
- `Refactor:` for code restructuring
- `Test:` for adding or updating tests
- `Docs:` for documentation changes

Examples:
```
Add: prorated pricing for plan switches
Fix: subscription status not updating after payment
Update: migrate subscriber_id to string type
Test: add tests for grace period transitions
```

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

## Questions?

If you have questions about contributing, feel free to open an issue or reach out to the maintainers.
