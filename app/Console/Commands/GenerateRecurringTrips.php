<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateRecurringTrips extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'trips:generate-recurring';


    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(\App\Services\RecurringTripService $svc): void
{
    \App\Models\Trip::where('is_template', true)
        ->where(fn($q) => $q->whereNull('recurrence_ends_on')->orWhere('recurrence_ends_on', '>=', today()))
        ->each(fn($t) => $this->info("#{$t->id}: +" . $svc->generate($t)));
}
}
