# CashierKPay

Laravel Cashier integration with [KPay](https://kpay.site) - Subscription & Payment management for Mobile Money in Africa.

## Overview

CashierKPay is a Laravel package that combines subscription management with KPay payment processing. It allows you to:

- Manage subscription plans with features and quotas
- Process payments via KPay (USSD and Gateway modes)
- Automatically activate subscriptions after payment confirmation
- Send reminder and expiration emails (Markdown, publishable)
- Handle plan switches with prorated pricing
- Auto-renew expired subscriptions via USSD

## Requirements

- PHP 8.2+
- Laravel 11, 12, or 13
- A KPay account with API credentials

## Installation

```bash
composer require vnuswilliams/cashier-kpay
```

Publish the configuration and migrations:

```bash
php artisan vendor:publish --tag="cashier-kpay-config"
php artisan vendor:publish --tag="cashier-kpay-migrations"
```

Run the migrations:

```bash
php artisan migrate
```

## Configuration

Add the following to your `.env` file:

```env
KPAY_API_KEY=your_api_key
KPAY_SECRET_KEY=your_secret_key
KPAY_WEBHOOK_SECRET=your_webhook_secret
KPAY_BASE_URL=https://admin.kpay.site
KPAY_TIMEOUT=30

CASHIER_PAYMENT_MODE=gateway
CASHIER_REMINDER_EMAILS=true
CASHIER_EXPIRATION_EMAILS=true
CASHIER_PAYMENT_CONFIRMATION_EMAILS=true
CASHIER_AUTO_RENEW_USSD=false
CASHIER_PRORATED_SWITCH=true
```

## Setup

### 1. Add the Trait to Your User Model

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use VnusWilliams\CashierKPay\Traits\kpayBillable;

class User extends Authenticatable
{
    use kpayBillable;

    // ...
}
```

### 2. Create Plans

```php
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\PlanFeature;

$plan = Plan::create([
    'name' => 'Lecteur',
    'slug' => 'lecteur',
    'description' => 'Accès à 5 livres par mois',
    'price' => 2000,
    'periodicity_type' => 'month',
    'periodicity' => 1,
    'trial_days' => 7,
    'grace_days' => 3,
]);

PlanFeature::create([
    'plan_id' => $plan->id,
    'slug' => 'reading_access',
    'name' => 'Accès lecture',
    'type' => 'boolean',
]);

PlanFeature::create([
    'plan_id' => $plan->id,
    'slug' => 'max_books',
    'name' => 'Livres par mois',
    'type' => 'consumable',
    'charges' => 5,
]);
```

## Usage

### Subscribing to a Plan

```php
$user->subscribeTo('lecteur');

// With phone number for USSD payment
$user->subscribeTo('lecteur', phoneNumber: '237670000001', provider: 'MTN_MOMO_CMR');
```

### Checking Subscription Status

```php
$user->hasActiveSubscription(); // true/false
$user->currentPlan(); // Plan instance or null
$user->subscriptionExpiresAt(); // Carbon instance or null
```

### Switching Plans

```php
// Switch to a new plan (prorated price calculated automatically)
$user->switchTo('bibliophile');

// Switch immediately (cuts access to old plan)
$user->switchTo('bibliophile', immediately: true);
```

### Feature Consumption

```php
// Check if user can read a book
$user->canConsume('max_books', 1);

// Mark a book as read
$user->consume('max_books', 1);

// Undo (if user deletes from history)
$user->release('max_books', 1);

// Get remaining books
$user->balance('max_books');
```

### Cancellation

```php
// Cancel subscription (access continues until ends_at)
$user->cancelSubscription();

// Suppress subscription (immediate expiration)
$user->suppressSubscription();

// Renew subscription
$user->renewSubscription();
```

---

## Examples

### Example 1: Blade / Controller (Book Store)

#### Routes

```php
// routes/web.php
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\BookController;

Route::get('/plans', [SubscriptionController::class, 'plans'])->name('plans');
Route::post('/subscribe', [SubscriptionController::class, 'subscribe'])->name('subscribe');
Route::get('/subscription/return', [SubscriptionController::class, 'return'])->name('subscription.return');

Route::middleware('cashier.subscribed')->group(function () {
    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::post('/books/{book}/read', [BookController::class, 'read'])->name('books.read');
});
```

#### SubscriptionController

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use VnusWilliams\CashierKPay\Facades\CashierKPay;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Enums\PaymentMode;

class SubscriptionController extends Controller
{
    public function plans()
    {
        $plans = Plan::where('is_active', true)->with('features')->get();

        return view('plans.index', compact('plans'));
    }

    public function subscribe(Request $request)
    {
        $request->validate([
            'plan' => 'required|string|exists:plans,slug',
        ]);

        $user = $request->user();
        $plan = Plan::where('slug', $request->plan)->firstOrFail();

        // Create subscription (status: suspended)
        $subscription = $user->subscribeTo($plan);

        // Initialize KPay payment in gateway mode
        $payment = CashierKPay::initPayment(
            $subscription,
            $subscription->price,
            mode: PaymentMode::Gateway,
        );

        // Redirect to KPay gateway
        return redirect($payment['gatewayUrl']);
    }

    public function return(Request $request)
    {
        $request->validate([
            'status' => 'required|string',
            'reference' => 'required|string',
        ]);

        if ($request->status === 'COMPLETED') {
            return redirect()->route('books.index')
                ->with('success', 'Votre abonnement est actif !');
        }

        return redirect()->route('plans')
            ->with('error', 'Le paiement a échoué.');
    }
}
```

#### BookController

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $books = Book::all();
        $remainingBooks = $user->balance('max_books');

        return view('books.index', compact('books', 'remainingBooks'));
    }

    public function read(Request $request, Book $book)
    {
        $user = $request->user();

        if (! $user->canConsume('max_books', 1)) {
            return back()->with('error', 'Vous avez atteint la limite de livres ce mois.');
        }

        $user->consume('max_books', 1);

        return view('books.read', compact('book'));
    }
}
```

#### Blade Views

**resources/views/plans/index.blade.php**

```blade
@extends('layouts.app')

@section('content')
<h1>Choisissez votre abonnement</h1>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    @foreach($plans as $plan)
    <div class="border rounded-lg p-6">
        <h2 class="text-xl font-bold">{{ $plan->name }}</h2>
        <p class="text-2xl font-bold my-4">{{ number_format($plan->price, 0) }} XAF/mois</p>

        <ul class="mb-6">
            @foreach($plan->features as $feature)
            <li>
                @if($feature->isBoolean())
                    {{ $feature->name }}
                @else
                    {{ $feature->name }}: {{ $feature->charges }} par mois
                @endif
            </li>
            @endforeach
        </ul>

        <form action="{{ route('subscribe') }}" method="POST">
            @csrf
            <input type="hidden" name="plan" value="{{ $plan->slug }}">
            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded">
                S'abonner
            </button>
        </form>
    </div>
    @endforeach
</div>
@endsection
```

**resources/views/books/index.blade.php**

```blade
@extends('layouts.app')

@section('content')
<h1>Bibliothèque</h1>

<div class="mb-4">
    <span class="font-bold">{{ $remainingBooks }}</span> livres restants ce mois
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    @foreach($books as $book)
    <div class="border rounded-lg p-4">
        <h3 class="font-bold">{{ $book->title }}</h3>
        <p class="text-gray-600">{{ $book->author }}</p>

        <form action="{{ route('books.read', $book) }}" method="POST" class="mt-4">
            @csrf
            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">
                Lire
            </button>
        </form>
    </div>
    @endforeach
</div>
@endsection
```

---

### Example 2: Livewire (Book Store)

#### Plan Livewire Component

**app/Livewire/PlansComponent.php**

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use VnusWilliams\CashierKPay\Facades\CashierKPay;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Enums\PaymentMode;

class PlansComponent extends Component
{
    public $plans;
    public $selectedPlan;
    public $phoneNumber;
    public $paymentUrl;

    public function mount()
    {
        $this->plans = Plan::where('is_active', true)->with('features')->get();
    }

    public function selectPlan($planSlug)
    {
        $this->selectedPlan = $planSlug;
    }

    public function subscribe()
    {
        $user = auth()->user();
        $plan = Plan::where('slug', $this->selectedPlan)->firstOrFail();

        // Create subscription (status: suspended)
        $subscription = $user->subscribeTo($plan);

        // Initialize KPay payment in gateway mode
        $payment = CashierKPay::initPayment(
            $subscription,
            $subscription->price,
            mode: PaymentMode::Gateway,
        );

        // Redirect to KPay gateway
        return redirect($payment['gatewayUrl']);
    }

    public function render()
    {
        return view('livewire.plans-component');
    }
}
```

**resources/views/livewire/plans-component.blade.php**

```blade
<div>
    <h1 class="text-2xl font-bold mb-6">Choisissez votre abonnement</h1>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($plans as $plan)
        <div
            class="border-2 rounded-lg p-6 cursor-pointer transition {{ $selectedPlan === $plan->slug ? 'border-blue-600 bg-blue-50' : 'border-gray-200' }}"
            wire:click="selectPlan('{{ $plan->slug }}')"
        >
            <h2 class="text-xl font-bold">{{ $plan->name }}</h2>
            <p class="text-2xl font-bold my-4">{{ number_format($plan->price, 0) }} XAF/mois</p>

            <ul class="mb-6 space-y-2">
                @foreach($plan->features as $feature)
                <li class="flex items-center">
                    @if($feature->isBoolean())
                        <span class="text-green-500 mr-2">&#10003;</span> {{ $feature->name }}
                    @else
                        <span class="text-green-500 mr-2">&#10003;</span> {{ $feature->name }}: {{ $feature->charges }}/mois
                    @endif
                </li>
                @endforeach
            </ul>

            @if($selectedPlan === $plan->slug)
                <button
                    wire:click="subscribe"
                    class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold"
                >
                    S'abonner maintenant
                </button>
            @endif
        </div>
        @endforeach
    </div>
</div>
```

#### Bibliothèque Livewire Component

**app/Livewire/LibraryComponent.php**

```php
<?php

namespace App\Livewire;

use App\Models\Book;
use Livewire\Component;

class LibraryComponent extends Component
{
    public $books;
    public $remainingBooks;
    public $readingBook;
    public $successMessage;
    public $errorMessage;

    public function mount()
    {
        $this->loadBooks();
    }

    public function loadBooks()
    {
        $user = auth()->user();
        $this->books = Book::all();
        $this->remainingBooks = $user->balance('max_books');
    }

    public function readBook($bookId)
    {
        $user = auth()->user();
        $book = Book::findOrFail($bookId);

        if (! $user->canConsume('max_books', 1)) {
            $this->errorMessage = 'Vous avez atteint la limite de livres ce mois.';
            $this->successMessage = null;
            return;
        }

        $user->consume('max_books', 1);
        $this->remainingBooks = $user->balance('max_books');
        $this->readingBook = $book;
        $this->successMessage = "Vous commencez la lecture de \"{$book->title}\".";
        $this->errorMessage = null;
    }

    public function closeReading()
    {
        $this->readingBook = null;
    }

    public function render()
    {
        return view('livewire.library-component');
    }
}
```

**resources/views/livewire/library-component.blade.php**

```blade
<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Ma Bibliothèque</h1>
        <div class="bg-blue-100 text-blue-800 px-4 py-2 rounded-lg">
            <span class="font-bold">{{ $remainingBooks }}</span> livres restants
        </div>
    </div>

    @if($successMessage)
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ $successMessage }}
        </div>
    @endif

    @if($errorMessage)
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ $errorMessage }}
        </div>
    @endif

    @if($readingBook)
        <div class="bg-gray-50 border rounded-lg p-6 mb-6">
            <div class="flex justify-between items-start">
                <div>
                    <h2 class="text-xl font-bold">{{ $readingBook->title }}</h2>
                    <p class="text-gray-600">{{ $readingBook->author }}</p>
                    <div class="mt-4 prose max-w-none">
                        {!! $readingBook->content !!}
                    </div>
                </div>
                <button wire:click="closeReading" class="text-gray-500 hover:text-gray-700">
                    &times;
                </button>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($books as $book)
        <div class="border rounded-lg p-4 hover:shadow-lg transition">
            <div class="h-40 bg-gray-200 rounded mb-4 flex items-center justify-center">
                @if($book->cover)
                    <img src="{{ $book->cover }}" alt="{{ $book->title }}" class="h-full object-cover rounded">
                @else
                    <span class="text-gray-400">&#128214;</span>
                @endif
            </div>

            <h3 class="font-bold text-lg">{{ $book->title }}</h3>
            <p class="text-gray-600 text-sm">{{ $book->author }}</p>
            <p class="text-gray-500 text-xs mt-1">{{ $book->pages }} pages</p>

            <button
                wire:click="readBook({{ $book->id }})"
                wire:loading.attr="disabled"
                class="mt-4 w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded transition disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="readBook({{ $book->id }})">Lire</span>
                <span wire:loading wire:target="readBook({{ $book->id }})">Chargement...</span>
            </button>
        </div>
        @endforeach
    </div>
</div>
```

#### Routes Livewire

```php
// routes/web.php
use App\Livewire\PlansComponent;
use App\Livewire\LibraryComponent;

Route::get('/plans', PlansComponent::class)->name('plans');

Route::middleware('cashier.subscribed')->group(function () {
    Route::get('/library', LibraryComponent::class)->name('library');
});
```

#### Scheduling

```php
// In app/Console/Kernel.php
$schedule->command('cashier:check-expiring')->daily();
```

---

## Middleware

Protect routes with the subscription middleware:

```php
// In routes/web.php or routes/api.php
Route::middleware('cashier.subscribed')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
});

// Check for specific plan
Route::middleware('cashier.subscribed:lecteur')->group(function () {
    Route::get('/premium-feature', [PremiumController::class, 'index']);
});
```

## Events

The package dispatches the following events:

| Event | When |
|-------|------|
| `SubscriptionCreated` | A new subscription is created |
| `SubscriptionActivated` | A subscription is activated after payment |
| `SubscriptionCanceled` | A subscription is canceled |
| `SubscriptionExpired` | A subscription expires |
| `SubscriptionRenewed` | A subscription is renewed |
| `SubscriptionSwitched` | A user switches to a new plan |
| `SubscriptionEnteredGracePeriod` | A subscription enters grace period |
| `PaymentCompleted` | A payment is confirmed via KPay |
| `PaymentFailed` | A payment fails |
| `FeatureQuotaReached` | A feature quota is exhausted |

## Mailables

The package includes three mailables (Markdown format, publishable):

- `PaymentConfirmedMail` - Sent after successful payment
- `SubscriptionExpiringMail` - Sent before subscription expires
- `SubscriptionExpiredMail` - Sent after subscription expires

### Publishing Views

```bash
php artisan vendor:publish --tag="cashier-kpay-views"
```

### Publishing Translations

```bash
php artisan vendor:publish --tag="cashier-kpay-lang"
```

## Jobs

### CheckExpiringSubscriptions

Checks for subscriptions approaching expiration and sends reminder emails.

```php
// Dispatch manually
\VnusWilliams\CashierKPay\Jobs\CheckExpiringSubscriptions::dispatch();

// Or via artisan command
php artisan cashier:check-expiring
```

## Configuration Options

| Key | Default | Description |
|-----|---------|-------------|
| `features.reminder_emails` | `true` | Enable/disable reminder emails |
| `features.expiration_emails` | `true` | Enable/disable expiration emails |
| `features.payment_confirmation_emails` | `true` | Enable/disable payment confirmation emails |
| `features.auto_renew_ussd` | `false` | Enable/disable auto-renewal via USSD |
| `features.prorated_switch` | `true` | Enable/disable prorated pricing on plan switch |
| `reminder_days` | `[7, 3, 1]` | Days before expiration to send reminders |
| `payment_mode` | `gateway` | Default payment mode (`ussd` or `gateway`) |

## Testing

```bash
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
