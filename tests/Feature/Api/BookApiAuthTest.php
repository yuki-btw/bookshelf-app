<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'title' => '認証API書籍',
            'author' => '著者',
            'isbn' => '9784101010014',
            'published_date' => '2020-01-01',
            'genres' => [Genre::factory()->create()->id],
        ], $override);
    }

    public function test_read_endpoints_do_not_require_authentication(): void
    {
        $book = Book::factory()->create();

        $this->getJson('/api/v1/books')->assertOk();
        $this->getJson('/api/v1/books/'.$book->id)->assertOk();
    }

    public function test_write_endpoints_return_401_without_token(): void
    {
        $book = Book::factory()->create();

        $this->postJson('/api/v1/books', $this->validInput())->assertUnauthorized()->assertExactJson(['message' => '認証が必要です。']);
        $this->putJson('/api/v1/books/'.$book->id, $this->validInput())->assertUnauthorized()->assertExactJson(['message' => '認証が必要です。']);
        $this->deleteJson('/api/v1/books/'.$book->id)->assertUnauthorized();
        $this->assertDatabaseCount('books', 1);
    }

    public function test_401_is_json_even_without_accept_header(): void
    {
        $this->post('/api/v1/books', $this->validInput())->assertUnauthorized()->assertJson(['message' => '認証が必要です。']);
    }

    public function test_bearer_token_authenticates_requests(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/books', $this->validInput())->assertCreated();
        $this->assertDatabaseHas('books', ['isbn' => '9784101010014', 'user_id' => $user->id]);
    }

    public function test_registrant_ignores_user_id_in_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/books', $this->validInput(['user_id' => $other->id]))->assertCreated();

        $this->assertDatabaseHas('books', ['isbn' => '9784101010014', 'user_id' => $user->id]);
    }

    public function test_other_users_book_cannot_be_updated_or_deleted(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/books/'.$book->id, $this->validInput(['isbn' => $book->isbn]))
            ->assertForbidden()->assertExactJson(['message' => 'この操作を実行する権限がありません。']);
        $this->deleteJson('/api/v1/books/'.$book->id)->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => $book->title]);
    }

    public function test_owner_can_update_and_delete(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        Sanctum::actingAs($owner);

        $this->putJson('/api/v1/books/'.$book->id, $this->validInput(['title' => '本人更新', 'isbn' => $book->isbn]))
            ->assertOk()->assertJsonPath('data.title', '本人更新');
        $this->deleteJson('/api/v1/books/'.$book->id)->assertNoContent();
    }
}
