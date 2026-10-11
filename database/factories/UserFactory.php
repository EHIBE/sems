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
            'department_id' => null,
            'active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function jpgAdmin(): static
    {
        return $this->staff(Role::JpgAdmin);
    }

    public function ssgOfficer(): static
    {
        return $this->staff(Role::SsgOfficer);
    }

    public function coaMember(): static
    {
        return $this->staff(Role::CoaMember);
    }

    public function tvpStaff(): static
    {
        return $this->staff(Role::TvpStaff);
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

    public function inDepartment(int $departmentId): static
    {
        return $this->state(fn (array $attributes): array => ['department_id' => $departmentId]);
    }

    private function staff(Role $role): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => $role,
            'email' => fake()->unique()->safeEmail(),
        ]);
    }
}
