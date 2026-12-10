<?php

namespace App\Console\Commands;

use App\Services\Partners\AccrualCalculator;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AccruePartnerFees extends Command
{
    protected $signature = 'partners:accrue
        {--month= : Month to calculate (YYYY-MM), default: the current one}
        {--from= : Catch up: calculate every month from YYYY-MM up to --month}';

    protected $description = 'Create the partner / colleague accrual lines of a month (safe to run repeatedly)';

    public function handle(AccrualCalculator $calculator): int
    {
        try {
            $to = $this->option('month') ? Carbon::createFromFormat('!Y-m', $this->option('month')) : now()->startOfMonth();
            $from = $this->option('from') ? Carbon::createFromFormat('!Y-m', $this->option('from')) : $to->copy();
        } catch (\Throwable) {
            $this->error('Use the format YYYY-MM, e.g. 2026-12');

            return self::FAILURE;
        }

        if ($from->gt($to)) {
            $this->error('--from is after --month');

            return self::FAILURE;
        }

        for ($m = $from->copy(); $m->lte($to); $m->addMonthNoOverflow()) {
            $result = $calculator->run($m);
            $this->line($m->format('Y-m').': '.collect($result)->map(fn ($n, $k) => "{$k}={$n}")->implode(', '));
        }

        return self::SUCCESS;
    }
}
