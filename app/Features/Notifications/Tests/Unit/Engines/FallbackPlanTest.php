<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\Engines\FallbackPlan;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\RecipientGroup;

it('plans the channels of each audience as docs 13 says', function (RecipientGroup $group, array $expected): void {
    expect(new FallbackPlan()->execute($group))->toBe($expected);
})->with([
    'organizer' => [RecipientGroup::Organizer, [[NotificationChannel::Reverb], [NotificationChannel::Email]]],
    'tabulator' => [RecipientGroup::Tabulator, [[NotificationChannel::Reverb], [NotificationChannel::Email]]],
    'publication' => [RecipientGroup::Publication, [[NotificationChannel::Reverb], [NotificationChannel::Email]]],
    'admin' => [RecipientGroup::Admin, [[NotificationChannel::Reverb], [NotificationChannel::Email]]],
    'volunteer' => [RecipientGroup::Volunteer, [[NotificationChannel::Reverb, NotificationChannel::WebPush]]],
    'assigned volunteers' => [RecipientGroup::AssignedVolunteers, [[NotificationChannel::Reverb, NotificationChannel::WebPush]]],
    'judge' => [RecipientGroup::Judge, [[NotificationChannel::Reverb]]],
    'assigned judges' => [RecipientGroup::AssignedJudges, [[NotificationChannel::Reverb]]],
]);
