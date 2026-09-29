<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class CouponPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'coupons.manage';
    }
}
