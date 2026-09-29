<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class BlogPostPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'content.manage';
    }
}
