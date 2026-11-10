<?php

declare(strict_types=1);

namespace App\Features\Directory\Models;

use App\Features\Directory\DTOs\VenueData;
use App\Features\Directory\Models\Traits\Forms\VenueFormTrait;
use App\Features\Directory\Models\Traits\Tables\VenueTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string|null $notes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\VenueFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'notes'])]
final class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasFactory;

    use VenueFormTrait;
    use VenueTableTrait;

    protected static function newFactory(): VenueFactory
    {
        return VenueFactory::new();
    }

    public function toData(): VenueData
    {
        return new VenueData(
            id: $this->id,
            name: $this->name,
            notes: $this->notes,
        );
    }
}
