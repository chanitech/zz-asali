<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    public function create(User $user, Product $product): Response
    {
        if ($this->eligibility->alreadyReviewed($user, $product)) {
            return Response::deny('You have already reviewed this product.');
        }

        return $this->eligibility->orderFor($user, $product) !== null
            ? Response::allow()
            : Response::deny('You can review a product once you have received it.');
    }
}
