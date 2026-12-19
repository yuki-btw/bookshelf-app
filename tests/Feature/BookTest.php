<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784101010014',
            'published_date' => '2020-01-01',
            'description' => '説明',
            'image_url' => 'https://example.com/a.png',
            'genres' => [Genre::factory()->create()->id],
        ], $override);
    }

    public function test_index_lists_books_with_pagination(): void
    {
        Book::factory()->count(12)->create();

        $this->get(route('books.index'))->assertOk()->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 12);
    }

    public function test_user_can_create_book_with_genres(): void
    {
        $user = User::factory()->create();
        $input = $this->validInput();

        $this->actingAs($user)->post(route('books.store'), $input)->assertRedirect();

        $book = Book::where('isbn', '9784101010014')->firstOrFail();
        $this->assertSame($user->id, $book->user_id);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $input['genres'][0]]);
        $this->get(route('books.show', $book))->assertSee('書籍を登録しました。');
    }

    public function test_isbn_with_hyphens_and_fullwidth_digits_is_normalized(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('books.store'), $this->validInput(['isbn' => '９７８-4101010014']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', ['isbn' => '9784101010014']);
    }

    public function test_store_validation_messages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('books.create'))->post(route('books.store'), [])
            ->assertRedirect(route('books.create'))
            ->assertSessionHasErrors([
                'title' => 'タイトルを入力してください。',
                'author' => '著者名を入力してください。',
                'isbn' => 'ISBNを入力してください。',
                'genres' => 'ジャンルを1つ以上選択してください。',
            ]);
    }

    public function test_published_date_is_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('books.store'), $this->validInput(['published_date' => null]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', ['isbn' => '9784101010014', 'published_date' => null]);
    }

    public function test_store_rejects_invalid_values(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => '9784101010014']);

        $this->actingAs($user)->post(route('books.store'), $this->validInput([
            'title' => str_repeat('あ', 256),
            'isbn' => '9784101010014',
            'published_date' => now()->addDay()->format('Y-m-d'),
            'image_url' => 'not-url',
            'description' => str_repeat('あ', 2001),
            'genres' => [9999],
        ]))->assertSessionHasErrors([
            'title' => 'タイトルは255文字以内で入力してください。',
            'isbn' => 'このISBNは既に登録されています。',
            'published_date' => '出版日は今日以前の日付を入力してください。',
            'image_url' => '画像URLは正しいURL形式で入力してください。',
            'description' => '説明は2000文字以内で入力してください。',
            'genres.0' => '選択されたジャンルが存在しません。',
        ]);

        $this->actingAs($user)->post(route('books.store'), $this->validInput(['isbn' => '123']))
            ->assertSessionHasErrors(['isbn' => 'ISBNは13桁の数字で入力してください。']);
    }

    public function test_show_displays_book_and_reviews(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create(['comment' => '素晴らしい本です']);

        $this->get(route('books.show', $book))->assertOk()->assertSee($book->title)->assertSee('素晴らしい本です');
    }

    public function test_show_works_for_logged_in_user_without_lazy_loading(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Review::factory()->for($book)->count(2)->create();
        $user->favoriteBooks()->attach($book);

        $this->actingAs($user)->get(route('books.show', $book))->assertOk()->assertSee('お気に入りから削除');
    }

    public function test_owner_can_update_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $genre = Genre::factory()->create();

        $this->actingAs($user)->get(route('books.edit', $book))->assertOk();
        $this->actingAs($user)->put(route('books.update', $book), $this->validInput([
            'title' => '更新後', 'isbn' => $book->isbn, 'genres' => [$genre->id],
        ]))->assertRedirect(route('books.show', $book));

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '更新後']);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $genre->id]);
    }

    public function test_update_rejects_other_books_isbn_but_allows_own(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $other = Book::factory()->create();

        $this->actingAs($user)->put(route('books.update', $book), $this->validInput(['isbn' => $other->isbn]))
            ->assertSessionHasErrors(['isbn' => 'このISBNは既に登録されています。']);
        $this->actingAs($user)->put(route('books.update', $book), $this->validInput(['isbn' => $book->isbn]))
            ->assertSessionHasNoErrors();
    }

    public function test_owner_can_delete_book_and_related_records(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        $review = Review::factory()->for($book)->create();
        $user->favoriteBooks()->attach($book);
        $review->likedByUsers()->attach($user);

        $this->actingAs($user)->delete(route('books.destroy', $book))->assertRedirect(route('books.index'));

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseCount('book_genre', 0);
        $this->assertDatabaseCount('favorites', 0);
        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_other_user_gets_403_on_edit_update_destroy(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($other)->get(route('books.edit', $book))->assertForbidden();
        $this->actingAs($other)->put(route('books.update', $book), $this->validInput())->assertForbidden();
        $this->actingAs($other)->delete(route('books.destroy', $book))->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_image_url_only_accepts_http_and_https(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('books.store'), $this->validInput(['image_url' => 'ftp://example.com/a.png']))
            ->assertSessionHasErrors(['image_url' => '画像URLは正しいURL形式で入力してください。']);
        $this->actingAs($user)->post(route('books.store'), $this->validInput(['image_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('image_url');
        $this->actingAs($user)->post(route('books.store'), $this->validInput(['image_url' => 'https://example.com/a.png']))
            ->assertSessionHasNoErrors();
    }
}
