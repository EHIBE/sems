<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models;

use App\Features\Coverage\DTOs\StaffData;
use App\Features\Coverage\Enums\StaffRole;
use App\Features\Coverage\Models\Traits\Forms\PublicationStaffFormTrait;
use App\Features\Coverage\Models\Traits\Tables\PublicationStaffTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\PublicationStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $edition_id
 * @property string $name
 * @property StaffRole $role
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\PublicationStaffFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'name', 'role', 'is_active'])]
final class PublicationStaff extends Model
{
    /** @use HasFactory<PublicationStaffFactory> */
    use HasFactory;

    use PublicationStaffFormTrait;
    use PublicationStaffTableTrait;

    protected $table = 'publication_staff';

    protected static function newFactory(): PublicationStaffFactory
    {
        return PublicationStaffFactory::new();
    }

    public function toData(): StaffData
    {
        return new StaffData(
            id: $this->id,
            editionId: $this->edition_id,
            name: $this->name,
            role: $this->role,
            isActive: $this->is_active,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        return [
            'edition_id' => $this->edition_id,
            'name' => $this->name,
            'role' => $this->role->value,
            'is_active' => $this->is_active,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_id' => 'integer',
            'role' => StaffRole::class,
            'is_active' => 'boolean',
        ];
    }
}
