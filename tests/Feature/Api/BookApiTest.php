<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'title' => 'API書籍',
            'author' => 'API著者',
            'isbn' => '9784101010014',
            'published_date' => '2020-01-01',
            'genres' => [Genre::factory()->create()->id],
        ], $override);
    }

    public function test_index_returns_structure_and_pagination(): void
    {
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->create());
        Review::factory()->for($book)->create(['rating' => 4]);
        Review::factory()->for($book)->create(['rating' => 5]);

        $this->getJson('/api/v1/books')->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'title', 'author', 'isbn', 'published_date', 'description', 'image_url', 'genres', 'average_rating', 'reviews_count', 'user' => ['id', 'name'], 'created_at']],
                'links', 'meta' => ['current_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('data.0.average_rating', 4.5)
            ->assertJsonPath('data.0.reviews_count', 2);
    }

    public function test_index_supports_keyword_genre_and_per_page(): void
    {
        $genre = Genre::factory()->create();
        $target = Book::factory()->create(['title' => '吾輩は猫である']);
        $target->genres()->attach($genre);
        Book::factory()->create(['author' => '夏目漱石']);
        Book::factory()->count(3)->create();

        $this->getJson('/api/v1/books?keyword=猫')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/books?keyword=夏目')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/books?genre_id='.$genre->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/books?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 2);
    }

    public function test_index_validates_query(): void
    {
        $this->getJson('/api/v1/books?per_page=101')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/v1/books?genre_id=9999')->assertStatus(422)->assertJsonValidationErrors('genre_id');
        $this->getJson('/api/v1/books?page=0')->assertStatus(422)->assertJsonValidationErrors('page');
    }

    public function test_show_returns_book_with_reviews(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create(['comment' => 'よい']);

        $this->getJson('/api/v1/books/'.$book->id)->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.reviews.0.comment', 'よい')
            ->assertJsonStructure(['data' => ['reviews' => [['id', 'user_name', 'rating', 'comment', 'created_at']]]]);
    }

    public function test_show_returns_404_json_for_missing_book(): void
    {
        $this->getJson('/api/v1/books/9999')->assertNotFound()->assertExactJson(['message' => '書籍が見つかりませんでした。']);
    }

    public function test_store_creates_book(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $input = $this->validInput();

        $this->postJson('/api/v1/books', $input)->assertCreated()->assertJsonPath('data.title', 'API書籍');

        $this->assertDatabaseHas('books', ['isbn' => '9784101010014', 'user_id' => $user->id]);
        $this->assertDatabaseHas('book_genre', ['genre_id' => $input['genres'][0]]);
    }

    public function test_store_validation_returns_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Book::factory()->create(['isbn' => '9784101010014']);

        $this->postJson('/api/v1/books', $this->validInput())->assertStatus(422)
            ->assertJsonPath('errors.isbn.0', 'このISBNは既に登録されています。');
        $this->postJson('/api/v1/books', [])->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'author', 'isbn', 'genres']);
    }

    public function test_update_changes_book(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $book = Book::factory()->for($owner)->create();

        $this->putJson('/api/v1/books/'.$book->id, $this->validInput(['title' => '更新', 'isbn' => $book->isbn]))
            ->assertOk()->assertJsonPath('data.title', '更新');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '更新']);
    }

    public function test_update_missing_book_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/books/9999', $this->validInput())->assertNotFound();
    }

    public function test_destroy_deletes_book(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $book = Book::factory()->for($owner)->create();

        $this->deleteJson('/api/v1/books/'.$book->id)->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_keyword_wildcards_are_escaped(): void
    {
        Book::factory()->create(['title' => '100%の本']);
        Book::factory()->create(['title' => '別の本']);

        $this->getJson('/api/v1/books?keyword='.urlencode('%'))->assertJsonCount(1, 'data');
    }
}
