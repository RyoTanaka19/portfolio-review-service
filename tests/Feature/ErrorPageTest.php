<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPageTest extends TestCase
{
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
}
