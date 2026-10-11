<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Events\Models\EventEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventEntry>
 */
final class EventEntryFactory extends Factory
{
    /**
     * @var class-string<EventEntry>
     */
    protected $model = EventEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => EventFactory::new(),
            'department_id' => DepartmentFactory::new(),
            'label' => null,
        ];
    }

    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $eventId]);
    }

    public function forDepartment(int $departmentId): static
    {
        return $this->state(fn (array $attributes): array => ['department_id' => $departmentId]);
    }

    public function labelled(string $label): static
    {
        return $this->state(fn (array $attributes): array => ['label' => $label]);
    }
}
