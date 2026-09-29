<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class ProductVariantPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'products.manage';
    }
}
