<?php

declare(strict_types=1);

use App\Features\Notifications\Broadcasting\ChannelName;
use App\Features\Notifications\Enums\RecipientGroup;

it('builds the role channels of docs/12 for the staff groups', function (): void {
    expect(ChannelName::role(RecipientGroup::Tabulator, 4))->toBe('role.tabulator.4');
    expect(ChannelName::role(RecipientGroup::Organizer, 4))->toBe('role.organizer.4');
    expect(ChannelName::role(RecipientGroup::Publication, 4))->toBe('role.publication.4');
    expect(ChannelName::role(RecipientGroup::Admin, null))->toBe('role.admin');
    expect(ChannelName::role(RecipientGroup::Admin, 4))->toBe('role.admin');
});

it('has no role channel for an edition that is not known or for a group that is not staff', function (): void {
    expect(ChannelName::role(RecipientGroup::Tabulator, null))->toBeNull();
    expect(ChannelName::role(RecipientGroup::Volunteer, 4))->toBeNull();
    expect(ChannelName::role(RecipientGroup::Judge, 4))->toBeNull();
});

it('reads a positive whole number and rejects everything else', function (int|string $value, ?int $expected): void {
    expect(ChannelName::id($value))->toBe($expected);
})->with([
    'a number' => [5, 5],
    'a numeric string' => ['5', 5],
    'zero' => [0, null],
    'negative' => [-3, null],
    'a leading zero' => ['05', null],
    'a decimal' => ['1.5', null],
    'a word' => ['abc', null],
    'empty' => ['', null],
    'padded' => [' 1', null],
    'too long' => ['99999999999999999999', null],
]);
