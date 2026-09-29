<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class ShippingMethodPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'shipping.manage';
    }
}
