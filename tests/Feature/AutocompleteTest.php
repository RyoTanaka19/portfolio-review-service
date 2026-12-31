<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 一覧の検索で出る、ユーザー名の入力候補
 */
class AutocompleteTest extends TestCase
{
    use RefreshDatabase;

    private function names(string $query): array
    {
        return $this->getJson('/autocomplete/users?'.http_build_query(['query' => $query]))->assertOk()->json('*.name');
    }

    public function test_matching_names_are_suggested_without_duplicates(): void
    {
        foreach (['山田花子', '山田太郎', '山田太郎', '佐藤次郎'] as $name) {
            User::factory()->create(['name' => $name]);
        }

        $this->assertEqualsCanonicalizing(['山田花子', '山田太郎'], $this->names('山田'));
        $this->assertSame([], $this->names('鈴木'));
        $this->assertSame([], $this->names(''));
    }

    public function test_up_to_ten_names_without_private_information(): void
    {
        User::factory()->count(11)->sequence(fn ($s) => ['name' => "見本{$s->index}"])->create();

        $users = $this->getJson('/autocomplete/users?query=見本')->assertOk()->assertJsonCount(10)->json();

        $this->assertSame(['id', 'name'], array_keys($users[0])); // メールアドレスなどは含めない
    }
}
