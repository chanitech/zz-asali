<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class TestimonialPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'content.manage';
    }
}
