<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * The admin's moderation queue. Customers never reach these abilities: they submit
     * through ProductReviewController, which authorizes against create() below instead.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('reviews.moderate');
    }

    public function view(User $user): bool
    {
        return $user->can('reviews.moderate');
    }

    public function update(User $user): bool
    {
        return $user->can('reviews.moderate');
    }

    public function delete(User $user): bool
    {
        return $user->can('reviews.moderate');
    }

    /**
     * A customer reviewing a product they bought. $product is only absent when Filament
     * probes whether a "New review" button should exist at all; nobody may create one there.
     */
    public function create(User $user, ?Product $product = null): bool|Response
    {
        if ($product === null) {
            return false;
        }

        if ($this->eligibility->alreadyReviewed($user, $product)) {
            return Response::deny('You have already reviewed this product.');
        }

        return $this->eligibility->orderFor($user, $product) !== null
            ? Response::allow()
            : Response::deny('You can review a product once you have received it.');
    }
}
