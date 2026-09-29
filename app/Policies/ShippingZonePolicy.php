<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class ShippingZonePolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'shipping.manage';
    }
}
