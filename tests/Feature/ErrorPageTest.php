<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_is_explained_in_japanese(): void
    {
        $this->get('/nai-page')->assertNotFound()->assertSee('ページが見つかりません')->assertSee('トップに戻る');
    }

    public function test_every_error_page_can_be_shown(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            $this->view("errors.{$status}")->assertSee('トップに戻る');
        }
    }

    public function test_impossible_numbers_in_url_are_not_found(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['99999999999999999999', 'abc'] as $number) {
            foreach (["/portfolio/{$number}", "/portfolio/{$number}/visit", "/portfolio/{$number}/accesses", "/portfolios/{$number}/edit", "/profile/{$number}"] as $url) {
                $this->get($url)->assertNotFound();
            }
            $this->post("/portfolio/{$number}/review-summary")->assertNotFound();
            $this->post("/reviews/{$number}/check")->assertNotFound();
            $this->post("/portfolios/{$number}/bookmark")->assertNotFound();
        }
    }
}
