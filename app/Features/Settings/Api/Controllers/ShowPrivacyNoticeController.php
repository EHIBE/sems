<?php

declare(strict_types=1);

namespace App\Features\Settings\Api\Controllers;

use App\Features\Settings\Api\Resources\PrivacyNoticeResource;
use App\Features\Settings\DTOs\PrivacyNoticeData;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final class ShowPrivacyNoticeController
{
    public function __invoke(SettingsReader $settings): PrivacyNoticeResource
    {
        return new PrivacyNoticeResource(new PrivacyNoticeData($settings->string(SettingKey::PrivacyNotice)));
    }
}
