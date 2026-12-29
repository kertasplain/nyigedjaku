<?php

namespace App\Observers;

use App\Models\SiteSetting;
use App\Services\SiteSettingService;

class SiteSettingObserver
{
    public function __construct(private readonly SiteSettingService $siteSettingService) {}

    public function saved(SiteSetting $setting): void
    {
        $this->siteSettingService->forgetCache();
    }

    public function deleted(SiteSetting $setting): void
    {
        $this->siteSettingService->forgetCache();
    }
}
