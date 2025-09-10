<?php

namespace Database\Seeders;

use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 50 tickets with various states
        Ticket::factory()
            ->count(30)
            ->create();

        // Create 10 unclassified tickets
        Ticket::factory()
            ->count(10)
            ->unclassified()
            ->create();

        // Create 5 tickets classified by users
        Ticket::factory()
            ->count(5)
            ->userClassified()
            ->create();

        // Create 5 tickets classified by AI
        Ticket::factory()
            ->count(5)
            ->aiClassified()
            ->create();
    }
}
