<?php

namespace App\Console\Commands;

use App\Jobs\ClassifyTicket;
use App\Models\Ticket;
use Illuminate\Console\Command;

class BulkClassifyTickets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:classify-bulk {--limit=10 : Maximum number of tickets to classify}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Classify unclassified tickets in bulk';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        
        $this->info("Finding unclassified tickets (limit: {$limit})...");
        
        $tickets = Ticket::whereNull('classified_at')
            ->limit($limit)
            ->get();

        if ($tickets->isEmpty()) {
            $this->info('No unclassified tickets found.');
            return 0;
        }

        $this->info("Found {$tickets->count()} unclassified tickets.");
        
        $bar = $this->output->createProgressBar($tickets->count());
        $bar->start();

        foreach ($tickets as $ticket) {
            ClassifyTicket::dispatch($ticket);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        
        $this->info("Dispatched classification jobs for {$tickets->count()} tickets.");
        $this->info('Run "php artisan queue:work" to process the jobs.');

        return 0;
    }
}
