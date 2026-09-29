<?php

namespace Tests\Feature\View\Components;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_uploaded_category_photo(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create(['name' => 'Raw Honey']);
        $category->addMedia(UploadedFile::fake()->image('raw-honey.jpg', 1200, 900))->toMediaCollection('image');

        $this->blade('<x-category-card :category="$category" />', ['category' => $category->fresh('media')])
            ->assertSee('raw-honey-card.webp', false)
            ->assertDontSee('<svg', false);
    }

    public function test_falls_back_to_the_illustration_without_a_photo(): void
    {
        $category = Category::factory()->create(['name' => 'Raw Honey']);

        $this->blade('<x-category-card :category="$category" />', ['category' => $category])
            ->assertSee('<svg', false)
            ->assertDontSee('<img', false);
    }
}
