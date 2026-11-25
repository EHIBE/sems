<?php

declare(strict_types=1);

namespace App\Features\Telegram\Contracts;

/**
 * A command that runs only for a sender on services.telegram.authorized_users.
 */
interface StaffCommand extends BotCommand {}
