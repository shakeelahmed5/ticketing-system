<?php

namespace App\Http\Controllers;

use App\Jobs\ClassifyTicket;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class TicketClassificationController extends Controller
{
    /**
     * Dispatch classification job for a ticket
     */
    public function classify(Ticket $ticket): JsonResponse
    {
        // Check if ticket is already classified
        if ($ticket->isClassified()) {
            return response()->json([
                'message' => 'Ticket is already classified',
                'classified_at' => $ticket->classified_at
            ], 400);
        }

        // Dispatch the classification job
        ClassifyTicket::dispatch($ticket);

        return response()->json([
            'message' => 'Classification job dispatched successfully',
            'ticket_id' => $ticket->id
        ]);
    }
}
