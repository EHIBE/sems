<?php

declare(strict_types=1);

use App\Features\Notifications\Broadcasting\AdminChannel;
use App\Features\Notifications\Broadcasting\JudgeChannel;
use App\Features\Notifications\Broadcasting\OrganizerChannel;
use App\Features\Notifications\Broadcasting\PublicationChannel;
use App\Features\Notifications\Broadcasting\TabulatorChannel;
use App\Features\Notifications\Broadcasting\UserChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel(TabulatorChannel::PATTERN, TabulatorChannel::class);
Broadcast::channel(OrganizerChannel::PATTERN, OrganizerChannel::class);
Broadcast::channel(PublicationChannel::PATTERN, PublicationChannel::class);
Broadcast::channel(AdminChannel::PATTERN, AdminChannel::class);
Broadcast::channel(UserChannel::PATTERN, UserChannel::class);
Broadcast::channel(JudgeChannel::PATTERN, JudgeChannel::class);
