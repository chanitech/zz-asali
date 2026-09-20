<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_a_published_page_with_its_markdown(): void
    {
        $page = Page::create(['slug' => 'about-us', 'title' => 'Our story', 'body' => 'We keep **bees**.']);

        $this->get(route('pages.show', $page))
            ->assertOk()
            ->assertSeeText('Our story')
            ->assertSee('<strong>bees</strong>', false);
    }

    public function test_returns_404_for_an_unpublished_page(): void
    {
        $page = Page::create(['slug' => 'draft', 'title' => 'Draft', 'body' => 'Not ready', 'is_published' => false]);

        $this->get(route('pages.show', $page))->assertNotFound();
    }

    public function test_returns_404_for_an_unknown_page(): void
    {
        $this->get('/pages/does-not-exist')->assertNotFound();
    }

    public function test_strips_scripts_from_page_content(): void
    {
        Page::create(['slug' => 'terms', 'title' => 'Terms', 'body' => "Read on.\n\n<script>alert('page')</script>"]);

        $this->get('/pages/terms')
            ->assertSeeText('Read on.')
            ->assertDontSee("<script>alert('page')</script>", false);
    }
}
