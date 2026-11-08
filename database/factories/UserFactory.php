<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    /**
     * @var class-string<User>
     */
    protected $model = User::class;

    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => null,
            'email_verified_at' => null,
            'password' => self::$password ??= Hash::make('password'),
            'role' => Role::Volunteer,
            'team_id' => null,
            'active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->staff(Role::SuperAdmin);
    }

    public function admin(): static
    {
        return $this->staff(Role::Admin);
    }

    public function organizer(): static
    {
        return $this->staff(Role::Organizer);
    }

    public function tabulator(): static
    {
        return $this->staff(Role::Tabulator);
    }

    public function publication(): static
    {
        return $this->staff(Role::Publication);
    }

    public function volunteer(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::Volunteer, 'email' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => ['must_change_password' => true]);
    }

    public function inTeam(int $teamId): static
    {
        return $this->state(fn (array $attributes): array => ['team_id' => $teamId]);
    }

    private function staff(Role $role): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => $role,
            'email' => fake()->unique()->safeEmail(),
        ]);
    }
}
