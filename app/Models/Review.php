<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// status and is_verified_purchase are deliberately not fillable: a customer
// can never approve their own review or mark it as verified.
#[Fillable(['product_id', 'user_id', 'order_id', 'rating', 'title', 'body'])]
class Review extends Model
{
    use HasFactory;

    /** Mirrors the column defaults so a freshly created model matches what the database holds. */
    protected $attributes = [
        'status' => 'pending',
        'is_verified_purchase' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'rating' => 'integer',
            'is_verified_purchase' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $refresh = fn (self $review) => $review->product?->refreshRatingStats();

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Moderation goes through here because `status` is not mass-assignable. */
    public function moderate(ReviewStatus $status): void
    {
        $this->forceFill(['status' => $status])->save();
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved);
    }
}
