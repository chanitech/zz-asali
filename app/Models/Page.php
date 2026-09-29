<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Model;

#[Guarded([])]
#[RouteKey('slug')]
class Page extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
