<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class BannerPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'content.manage';
    }
}
