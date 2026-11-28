<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Models\Subscription;
use Illuminate\Console\Command;

class ExpireAccessCommand extends Command
{
    protected $signature = 'lms:expire-access';

    protected $description = 'Mark enrollments and subscriptions whose access window ended as expired';

    public function handle(): int
    {
        $e = Enrollment::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now())->update(['status' => 'expired']);
        $s = Subscription::where('status', 'active')->whereNotNull('ends_at')->where('ends_at', '<=', now())->update(['status' => 'expired']);
        $this->info("Expired {$e} enrollments and {$s} subscriptions.");

        return self::SUCCESS;
    }
}
