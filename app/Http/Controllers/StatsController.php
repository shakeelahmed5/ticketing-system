<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketCategories;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function index(): JsonResponse
    {
        $stats = [
            'status_counts' => $this->getStatusCounts(),
            'category_counts' => $this->getCategoryCounts(),
            'total_tickets' => Ticket::count(),
            'classified_tickets' => Ticket::whereNotNull('classified_at')->count(),
            'unclassified_tickets' => Ticket::whereNull('classified_at')->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get ticket counts by status
     */
    private function getStatusCounts(): array
    {
        $counts = Ticket::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $statuses = Ticket::getStatuses();
        $result = [];

        foreach ($statuses as $status) {
            $result[] = [
                'status' => $status,
                'count' => $counts[$status] ?? 0,
                'label' => ucfirst($status)
            ];
        }

        return $result;
    }

    /**
     * Get ticket counts by category
     */
    private function getCategoryCounts(): array
    {
        $counts = Ticket::selectRaw('category, COUNT(*) as count')
            ->whereNotNull('category')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        $categories = TicketCategories::all();
        $result = [];

        foreach ($categories as $key => $label) {
            $result[] = [
                'category' => $key,
                'count' => $counts[$key] ?? 0,
                'label' => $label
            ];
        }

        // Add unclassified count
        $unclassifiedCount = Ticket::whereNull('category')->count();
        if ($unclassifiedCount > 0) {
            $result[] = [
                'category' => 'unclassified',
                'count' => $unclassifiedCount,
                'label' => 'Unclassified'
            ];
        }

        return $result;
    }
}
