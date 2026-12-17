<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IsbnSearchTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://www.googleapis.com/books/v1/volumes*';

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/books/isbn/9784101010014')->assertRedirect(route('login'));
    }

    public function test_returns_book_information(): void
    {
        Http::fake([self::URL => Http::response(['items' => [['volumeInfo' => [
            'title' => '吾輩は猫である',
            'authors' => ['夏目漱石', '共著者'],
            'description' => '説明',
            'publishedDate' => '1905-01-01',
            'imageLinks' => ['thumbnail' => 'http://books.google.com/a.jpg'],
        ]]]])]);

        $this->actingAs(User::factory()->create())->getJson('/books/isbn/9784101010014')
            ->assertOk()
            ->assertExactJson([
                'title' => '吾輩は猫である',
                'author' => '夏目漱石、共著者',
                'description' => '説明',
                'image_url' => 'https://books.google.com/a.jpg',
                'published_date' => '1905-01-01',
            ]);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'isbn%3A9784101010014'));
    }

    public function test_returns_404_when_not_found(): void
    {
        Http::fake([self::URL => Http::response(['totalItems' => 0])]);

        $this->actingAs(User::factory()->create())->getJson('/books/isbn/9784101010014')
            ->assertNotFound()->assertExactJson(['error' => '該当する書籍が見つかりませんでした。']);
    }

    public function test_returns_503_when_api_fails(): void
    {
        Http::fake([self::URL => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())->getJson('/books/isbn/9784101010014')
            ->assertStatus(503)->assertExactJson(['error' => '書籍情報の取得に失敗しました。時間をおいて再度お試しください。']);
    }

    public function test_returns_503_when_connection_times_out(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->actingAs(User::factory()->create())->getJson('/books/isbn/9784101010014')->assertStatus(503);
    }

    public function test_returns_422_when_isbn_is_not_13_digits(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())->getJson('/books/isbn/12345')
            ->assertStatus(422)->assertExactJson(['error' => 'ISBNは13桁の数字で入力してください。']);
        $this->actingAs(User::factory()->create())->getJson('/books/isbn/97841010100ab')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_result_is_cached_for_a_day(): void
    {
        Cache::flush();
        Http::fake([self::URL => Http::response(['items' => [['volumeInfo' => ['title' => 'キャッシュ']]]])]);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/books/isbn/9784101010014')->assertOk();
        $this->actingAs($user)->getJson('/books/isbn/9784101010014')->assertOk()->assertJsonPath('title', 'キャッシュ');

        Http::assertSentCount(1);
    }
}
