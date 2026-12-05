<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Actions\CloseHelpTicketAction;
use App\Features\Settings\Actions\OpenHelpTicketAction;
use App\Features\Settings\Actions\ReplyToHelpTicketAction;
use App\Features\Settings\DTOs\OpenHelpTicketData;
use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Events\HelpTicketAnswered;
use App\Features\Settings\Events\HelpTicketOpened;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidHelpTicketException;
use App\Features\Settings\Models\HelpTicket;
use App\Features\Settings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

function ticketActor(Role $role): User
{
    $user = Users::with($role);
    assert($user instanceof User);

    return $user;
}

function ticketAuditCount(string $action): int
{
    return DB::table('audit_log')->where('action', $action)->count();
}

it('opens a ticket for organizer, tabulator and publication staff with an audit row and an event', function (Role $role): void {
    Event::fake([HelpTicketOpened::class]);
    $user = ticketActor($role);

    $ticket = resolve(OpenHelpTicketAction::class)->execute($user->toActorData(), new OpenHelpTicketData('Cannot sign in', 'The page stays blank.'));

    expect($ticket->requester_id)->toBe($user->id)
        ->and($ticket->panel)->toBe($role->value)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and(ticketAuditCount('help_ticket.opened'))->toBe(1);
    Event::assertDispatched(HelpTicketOpened::class);
})->with([Role::Organizer, Role::Tabulator, Role::Publication]);

it('refuses opening a ticket as admin or volunteer', function (Role $role): void {
    $actor = ticketActor($role)->toActorData();

    expect(fn () => resolve(OpenHelpTicketAction::class)->execute($actor, new OpenHelpTicketData('Hi', 'Hello')))
        ->toThrow(ForbiddenException::class)
        ->and(ticketAuditCount('auth.denied'))->toBe(1)
        ->and(HelpTicket::query()->count())->toBe(0);
})->with([Role::Admin, Role::Volunteer]);

it('validates the subject and message lengths', function (string $subject, string $message): void {
    $actor = ticketActor(Role::Organizer)->toActorData();

    expect(fn () => resolve(OpenHelpTicketAction::class)->execute($actor, new OpenHelpTicketData($subject, $message)))
        ->toThrow(InvalidHelpTicketException::class);
})->with([
    'empty subject' => ['', 'Message'],
    'long subject' => [str_repeat('a', 121), 'Message'],
    'empty message' => ['Subject', ''],
    'long message' => ['Subject', str_repeat('a', 2001)],
]);

it('lets the admin reply and close, and notifies the requester through an event', function (): void {
    Event::fake([HelpTicketAnswered::class]);
    $ticket = HelpTicket::factory()->create();
    $admin = ticketActor(Role::Admin)->toActorData();

    $answered = resolve(ReplyToHelpTicketAction::class)->execute($admin, $ticket->id, 'Clear your cache.');

    expect($answered->status)->toBe(TicketStatus::Answered)
        ->and($answered->reply)->toBe('Clear your cache.')
        ->and($answered->replied_at)->not->toBeNull()
        ->and(ticketAuditCount('help_ticket.answered'))->toBe(1);
    Event::assertDispatched(HelpTicketAnswered::class, fn (HelpTicketAnswered $event): bool => $event->requesterId === $ticket->requester_id);

    expect(resolve(CloseHelpTicketAction::class)->execute($admin, $ticket->id)->status)->toBe(TicketStatus::Closed)
        ->and(ticketAuditCount('help_ticket.closed'))->toBe(1)
        ->and(fn () => resolve(ReplyToHelpTicketAction::class)->execute($admin, $ticket->id, 'Again'))->toThrow(InvalidHelpTicketException::class);
});

it('refuses reply and close for every role but admin', function (Role $role): void {
    $ticket = HelpTicket::factory()->create();
    $actor = ticketActor($role)->toActorData();

    expect(fn () => resolve(ReplyToHelpTicketAction::class)->execute($actor, $ticket->id, 'Hi'))->toThrow(ForbiddenException::class)
        ->and(fn () => resolve(CloseHelpTicketAction::class)->execute($actor, $ticket->id))->toThrow(ForbiddenException::class)
        ->and(ticketAuditCount('auth.denied'))->toBe(2)
        ->and($ticket->refresh()->status)->toBe(TicketStatus::Open);
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('shows staff only their own tickets and the admin all of them', function (): void {
    $mine = HelpTicket::factory()->create();
    $other = HelpTicket::factory()->create();
    $owner = User::query()->findOrFail($mine->requester_id);

    $visible = fn (User $user): array => HelpTicket::visibleToQuery(HelpTicket::query(), $user->toActorData())->pluck('id')->all();

    expect($visible($owner))->toBe([$mine->id])
        ->and($visible(ticketActor(Role::Admin)))->toEqualCanonicalizing([$mine->id, $other->id])
        ->and(Gate::forUser($owner)->allows('view', $other))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $mine))->toBeTrue();
});
