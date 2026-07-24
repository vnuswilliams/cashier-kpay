<?php

namespace VnusWilliams\CashierKPay\Console\Commands;

use Illuminate\Console\Schedulable;
use Illuminate\Support\Facades\Schedule;
use VnusWilliams\CashierKPay\Jobs\CheckExpiringSubscriptions as CheckExpiringJob;

class CheckExpiring extends \Illuminate\Console\Command
{
    protected $signature = 'cashier:check-expiring';

    protected $description = 'Check expiring subscriptions and send reminder/expiration emails';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        CheckExpiringJob::dispatchSync();

        $this->info('Expiring subscription check completed successfully.');

        return self::SUCCESS;
    }

    /**
     * Define the command's schedule.
     */
    public function schedule(Schedule $schedule): void
    {
        $schedule->daily();
    }
}
