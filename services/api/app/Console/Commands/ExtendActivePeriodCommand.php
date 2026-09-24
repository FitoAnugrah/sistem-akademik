<?php

namespace App\Console\Commands;

use App\Models\AcademicPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ExtendActivePeriodCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'academic:extend-active-period
                            {--days=365 : Number of days from today to set as the new ends_at}
                            {--dry-run : Preview the update without applying it}';

    /**
     * The console command description.
     */
    protected $description = 'Safely extend the active academic period\'s ends_at date for development. Does not touch any student, KRS, or grade data.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $period = AcademicPeriod::where('status', 'active')->first();

        if (!$period) {
            $this->error('No active academic period found.');
            $this->line('Create or activate a period first.');
            return self::FAILURE;
        }

        $newEndsAt = Carbon::now()->addDays((int) $this->option('days'))->toDateString();

        $this->info("Active period found: [{$period->code}] {$period->name}");
        $this->line("  Current ends_at : {$period->ends_at->toDateString()}");
        $this->line("  New ends_at     : {$newEndsAt}");

        if ($this->option('dry-run')) {
            $this->warn('[DRY RUN] No changes applied.');
            return self::SUCCESS;
        }

        // Safety: only update ends_at — never touches status, enrolled data, or other fields
        $period->ends_at = $newEndsAt;
        $period->save();

        $this->info("Active period [{$period->code}] ends_at updated to {$newEndsAt}.");
        $this->line('KRS operations are now unblocked for development.');

        return self::SUCCESS;
    }
}
