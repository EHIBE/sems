<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Models\HelpTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HelpTicket>
 */
final class HelpTicketFactory extends Factory
{
    /**
     * @var class-string<HelpTicket>
     */
    protected $model = HelpTicket::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->organizer(),
            'requester_name' => 'Requester',
            'panel' => 'organizer',
            'subject' => 'I need help',
            'message' => 'The page does not load.',
            'status' => TicketStatus::Open,
        ];
    }

    public function answered(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => TicketStatus::Answered, 'reply' => 'Try again.', 'replied_at' => now()]);
    }
}
