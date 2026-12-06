<?php

declare(strict_types=1);

namespace App\Features\Settings\Models;

use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Models\Traits\Forms\HelpTicketFormTrait;
use App\Features\Settings\Models\Traits\Tables\HelpTicketTableTrait;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\HelpTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @property int $id
 * @property int $requester_id
 * @property string $requester_name
 * @property string $panel
 * @property string $subject
 * @property string $message
 * @property TicketStatus $status
 * @property string|null $reply
 * @property int|null $replied_by
 * @property CarbonImmutable|null $replied_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\HelpTicketFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['requester_id', 'requester_name', 'panel', 'subject', 'message'])]
final class HelpTicket extends Model
{
    public const int SUBJECT_MAX_LENGTH = 120;

    public const int MESSAGE_MAX_LENGTH = 2000;

    /** @use HasFactory<HelpTicketFactory> */
    use HasFactory;

    use HelpTicketFormTrait;
    use HelpTicketTableTrait;

    /**
     * @param  Builder<HelpTicket>  $query
     * @return Builder<HelpTicket>
     */
    public static function visibleToQuery(Builder $query, ActorData $actor): Builder
    {
        return $actor->hasRole(Role::Admin) ? $query : $query->where('requester_id', (int) $actor->id);
    }

    /**
     * @param  Builder<HelpTicket>  $query
     * @return Builder<HelpTicket>
     */
    public static function withReplierNameQuery(Builder $query): Builder
    {
        return $query->addSelect(['replier_name' => static fn (QueryBuilder $users): QueryBuilder => $users
            ->from('users')
            ->select('name')
            ->whereColumn('users.id', 'help_tickets.replied_by')
            ->whereNull('users.deleted_at')
            ->limit(1),
        ]);
    }

    public function answeredByLabel(): string
    {
        if ($this->replied_by === null) {
            return 'Not answered yet';
        }

        $name = $this->getAttribute('replier_name');

        return is_string($name) ? $name : 'Former admin';
    }

    /**
     * @return array{panel: string, subject: string, status: string}
     */
    public function auditValues(): array
    {
        return [
            'panel' => $this->panel,
            'subject' => $this->subject,
            'status' => $this->status->value,
        ];
    }

    protected static function newFactory(): HelpTicketFactory
    {
        return HelpTicketFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requester_id' => 'integer',
            'replied_by' => 'integer',
            'status' => TicketStatus::class,
            'replied_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
