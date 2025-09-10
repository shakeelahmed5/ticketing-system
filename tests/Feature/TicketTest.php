<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_ticket(): void
    {
        $ticketData = [
            'subject' => 'Test Ticket',
            'body' => 'This is a test ticket description.',
        ];

        $response = $this->postJson('/api/tickets', $ticketData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'id',
                    'subject',
                    'body',
                    'status',
                    'created_at',
                    'updated_at',
                ]);

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Test Ticket',
            'body' => 'This is a test ticket description.',
            'status' => 'new',
        ]);
    }

    public function test_can_list_tickets(): void
    {
        Ticket::factory()->count(3)->create();

        $response = $this->getJson('/api/tickets');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id',
                            'subject',
                            'body',
                            'status',
                            'created_at',
                            'updated_at',
                        ]
                    ],
                    'current_page',
                    'last_page',
                ]);
    }

    public function test_can_get_ticket_details(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->getJson("/api/tickets/{$ticket->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'body' => $ticket->body,
                ]);
    }

    public function test_can_update_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $updateData = [
            'status' => 'open',
            'category' => 'technical',
            'note' => 'Updated ticket',
        ];

        $response = $this->patchJson("/api/tickets/{$ticket->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'status' => 'open',
                    'category' => 'technical',
                    'note' => 'Updated ticket',
                ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'open',
            'category' => 'technical',
            'note' => 'Updated ticket',
        ]);
    }

    public function test_can_get_stats(): void
    {
        Ticket::factory()->count(5)->create();

        $response = $this->getJson('/api/stats');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status_counts',
                    'category_counts',
                    'total_tickets',
                    'classified_tickets',
                    'unclassified_tickets',
                ]);
    }
}
