<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    /**
     * Display a listing of tickets
     */
    public function index(Request $request)
    {
        $query = Ticket::query()
            ->search($request->get('search'))
            ->byStatus($request->get('status'))
            ->byCategory($request->get('category'))
            ->orderBy('created_at', 'desc');

        // Handle CSV export
        if ($request->get('export') === 'csv') {
            return $this->exportCsv($query->get());
        }

        // Pagination
        $perPage = min($request->get('per_page', 15), 100);
        $tickets = $query->paginate($perPage);

        return response()->json($tickets);
    }

    /**
     * Store a newly created ticket
     */
    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = Ticket::create($request->validated());

        return response()->json($ticket, 201);
    }

    /**
     * Display the specified ticket
     */
    public function show(Ticket $ticket): JsonResponse
    {
        return response()->json($ticket);
    }

    /**
     * Update the specified ticket
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $validated = $request->validated();
        
        $ticket->update($validated);

        return response()->json($ticket);
    }

    /**
     * Export tickets as CSV
     */
    private function exportCsv($tickets): StreamedResponse
    {
        $filename = 'tickets_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($tickets) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'ID', 'Subject', 'Status', 'Category', 'Confidence', 'Source', 
                'Note', 'Classified At', 'Created At', 'Updated At'
            ]);

            // CSV data
            foreach ($tickets as $ticket) {
                fputcsv($file, [
                    $ticket->id,
                    $ticket->subject,
                    $ticket->status,
                    $ticket->category,
                    $ticket->category_confidence,
                    $ticket->category_source,
                    $ticket->note,
                    $ticket->classified_at?->format('Y-m-d H:i:s'),
                    $ticket->created_at->format('Y-m-d H:i:s'),
                    $ticket->updated_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return new StreamedResponse($callback, 200, $headers);
    }
}
