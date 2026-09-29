<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// status and admin_notes are here for the admin panel; the public enquiry form (built in a
// later phase) will validate its own narrow field list before create(), so this does not
// let an applicant set their own status.
#[Fillable([
    'user_id', 'name', 'company', 'email', 'phone', 'business_type',
    'estimated_volume', 'products_interested', 'message', 'status', 'admin_notes',
])]
class WholesaleInquiry extends Model
{
    /** Mirrors the column defaults so a freshly created model matches what the database holds. */
    protected $attributes = [
        'status' => 'new',
    ];

    protected function casts(): array
    {
        return ['status' => InquiryStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
