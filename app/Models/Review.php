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

    /** "Amina J.": first name and last initial, so reviews don't publish full names. */
    public function authorName(): string
    {
        $parts = preg_split('/\s+/', trim($this->user->name ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: ['Customer'];

        return count($parts) > 1 ? $parts[0].' '.mb_substr(end($parts), 0, 1).'.' : $parts[0];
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
