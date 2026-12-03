<?php

namespace App\Console\Commands;

use App\Services\Billing\PlanExpiryReminderService;
use Illuminate\Console\Command;

/**
 * Sends the automated plan-expiry reminder emails. Runs inline (cache-gated)
 * on authenticated requests too, so hosts without cron still get it; this
 * command is for anyone who wants a guaranteed daily cadence via OS cron:
 *   0 9 * * *  php /path/artisan plans:remind-expiry
 */
class RemindPlanExpiryCommand extends Command
{
    protected $signature = 'plans:remind-expiry {--limit=1000}';
    protected $description = 'Email workspace owners whose paid plan is about to expire (once per threshold per period).';

    public function handle(PlanExpiryReminderService $svc): int
    {
        if (! PlanExpiryReminderService::enabled()) {
            $this->warn('Plan-expiry reminder emails are turned off (enable them on Admin → Email campaigns).');
            return self::SUCCESS;
        }

        $n = $svc->sweep((int) $this->option('limit'));
        $this->info("Sent {$n} plan-expiry reminder email(s).");

        return self::SUCCESS;
    }
}
