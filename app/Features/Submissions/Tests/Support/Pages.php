<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource\Pages\ListResultMonitor;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource\Pages\ListResultFeed;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use LogicException;

final class Pages
{
    /**
     * @param  Testable<Component>  $component
     */
    public static function feed(Testable $component): ListResultFeed
    {
        $page = $component->instance();

        return $page instanceof ListResultFeed ? $page : throw new LogicException('The component is not the result feed.');
    }

    /**
     * @param  Testable<Component>  $component
     */
    public static function monitor(Testable $component): ListResultMonitor
    {
        $page = $component->instance();

        return $page instanceof ListResultMonitor ? $page : throw new LogicException('The component is not the result monitor.');
    }
}
