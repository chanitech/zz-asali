<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Model;

#[Guarded([])]
#[RouteKey('slug')]
class Page extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
