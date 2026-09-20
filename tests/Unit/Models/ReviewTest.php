<?php

namespace Tests\Unit\Models;

use App\Models\Review;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    public static function reviewerNames(): array
    {
        return [
            'first and last name' => ['Amina Juma', 'Amina J.'],
            'single name' => ['Madonna', 'Madonna'],
            'several names use the last as the initial' => ['Jean Claude Van Damme', 'Jean D.'],
            'extra whitespace' => ['  Baraka   Mushi ', 'Baraka M.'],
            'non-latin initial' => ['Ólafur Ægir', 'Ólafur Æ.'],
            'blank name' => ['', 'Customer'],
        ];
    }

    #[DataProvider('reviewerNames')]
    public function test_shows_the_first_name_and_last_initial_only(string $name, string $expected): void
    {
        $review = new Review;
        $review->setRelation('user', new User(['name' => $name]));

        $this->assertSame($expected, $review->authorName());
    }
}
