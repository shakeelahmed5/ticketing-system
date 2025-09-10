<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Support\TicketCategories;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Ticket::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = array_keys(TicketCategories::all());
        $statuses = Ticket::getStatuses();
        
        return [
            'subject' => $this->faker->sentence(6),
            'body' => $this->faker->paragraphs(3, true),
            'status' => $this->faker->randomElement($statuses),
            'category' => $this->faker->randomElement($categories),
            'category_explanation' => $this->faker->sentence(),
            'category_confidence' => $this->faker->randomFloat(2, 0.5, 0.95),
            'category_source' => $this->faker->randomElement(['ai', 'user']),
            'note' => $this->faker->optional(0.3)->paragraph(),
            'classified_at' => $this->faker->optional(0.8)->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /**
     * Indicate that the ticket is unclassified.
     */
    public function unclassified(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => null,
            'category_explanation' => null,
            'category_confidence' => null,
            'classified_at' => null,
        ]);
    }

    /**
     * Indicate that the ticket is classified by AI.
     */
    public function aiClassified(): static
    {
        return $this->state(fn (array $attributes) => [
            'category_source' => 'ai',
            'classified_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    /**
     * Indicate that the ticket is classified by user.
     */
    public function userClassified(): static
    {
        return $this->state(fn (array $attributes) => [
            'category_source' => 'user',
            'classified_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ]);
    }
}
