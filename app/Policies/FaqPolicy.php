<?php

namespace App\Policies;

use App\Policies\Concerns\GatedByPermission;

class FaqPolicy
{
    use GatedByPermission;

    protected function permission(): string
    {
        return 'content.manage';
    }
}
