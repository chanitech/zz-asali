<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class ProductPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'products.manage';
    }
}
