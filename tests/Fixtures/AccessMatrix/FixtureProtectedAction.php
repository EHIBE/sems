<?php

declare(strict_types=1);

namespace Tests\Fixtures\AccessMatrix;

use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility('fixture.act')]
final class FixtureProtectedAction {}
