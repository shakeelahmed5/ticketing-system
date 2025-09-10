<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\TicketClassifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ClassifyTicket implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Ticket $ticket
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(TicketClassifier $classifier): void
    {
        try {
            $classification = $classifier->classify($this->ticket);

            // If category was set by user, keep it but update explanation and confidence
            if ($this->ticket->category_source === 'user') {
                $this->ticket->update([
                    'category_explanation' => $classification['explanation'],
                    'category_confidence' => $classification['confidence'],
                    'classified_at' => now(),
                ]);
            } else {
                // Update all classification fields
                $this->ticket->update([
                    'category' => $classification['category'],
                    'category_explanation' => $classification['explanation'],
                    'category_confidence' => $classification['confidence'],
                    'classified_at' => now(),
                ]);
            }

            Log::info('Ticket classified successfully', [
                'ticket_id' => $this->ticket->id,
                'category' => $classification['category'],
                'confidence' => $classification['confidence']
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to classify ticket', [
                'ticket_id' => $this->ticket->id,
                'error' => $e->getMessage()
            ]);

            // Mark as classified even if failed to prevent infinite retries
            $this->ticket->update([
                'classified_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Ticket classification job failed permanently', [
            'ticket_id' => $this->ticket->id,
            'error' => $exception->getMessage()
        ]);

        // Mark as classified to prevent infinite retries
        $this->ticket->update([
            'classified_at' => now(),
        ]);
    }
}
