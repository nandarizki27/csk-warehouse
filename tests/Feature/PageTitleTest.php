<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageTitleTest extends TestCase
{
    public function test_page_title_and_subtitle_are_rendered_in_header(): void
    {
        $owner = $this->makeUser(['email' => 'owner@demo.test']);

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertSee('<h1 class="truncate text-lg font-bold text-gray-900">Dashboard</h1>', false)
            ->assertSee('Ringkasan gudang kentang & hutang supplier')
            ->assertSee('<title>Dashboard · Gudang CSK</title>', false);
    }
}
