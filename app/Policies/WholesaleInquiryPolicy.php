<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class WholesaleInquiryPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'customers.manage';
    }
}
