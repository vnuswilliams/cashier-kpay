<?php

namespace VnusWilliams\CashierKPay\Tests;

use Illuminate\Database\Eloquent\Model;

class FakeSubscriber extends Model
{
    use \VnusWilliams\CashierKPay\Traits\kpayBillable;

    protected $table = 'users';
}
