<?php

declare(strict_types=1);

use App\Features\Notifications\Broadcasting\CoaChannel;
use App\Features\Notifications\Broadcasting\JpgChannel;
use App\Features\Notifications\Broadcasting\JudgeChannel;
use App\Features\Notifications\Broadcasting\SsgChannel;
use App\Features\Notifications\Broadcasting\TvpChannel;
use App\Features\Notifications\Broadcasting\UserChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel(CoaChannel::PATTERN, CoaChannel::class);
Broadcast::channel(SsgChannel::PATTERN, SsgChannel::class);
Broadcast::channel(TvpChannel::PATTERN, TvpChannel::class);
Broadcast::channel(JpgChannel::PATTERN, JpgChannel::class);
Broadcast::channel(UserChannel::PATTERN, UserChannel::class);
Broadcast::channel(JudgeChannel::PATTERN, JudgeChannel::class);
