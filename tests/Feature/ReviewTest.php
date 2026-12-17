<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_post_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 5, 'comment' => '最高'])
            ->assertRedirect(route('books.show', $book));

        $this->assertDatabaseHas('reviews', ['user_id' => $user->id, 'book_id' => $book->id, 'rating' => 5, 'comment' => '最高']);
    }

    public function test_comment_is_optional(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 3])->assertSessionHasNoErrors();
    }

    public function test_rating_validation(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $book), [])
            ->assertSessionHasErrors(['rating' => '評価を選択してください。']);
        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 6])
            ->assertSessionHasErrors(['rating' => '評価は1〜5の範囲で選択してください。']);
        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 0])
            ->assertSessionHasErrors(['rating' => '評価は1〜5の範囲で選択してください。']);
        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 3, 'comment' => str_repeat('あ', 1001)])
            ->assertSessionHasErrors(['comment' => 'コメントは1000文字以内で入力してください。']);
    }

    public function test_one_review_per_book_can_be_enabled_by_config(): void
    {
        config(['bookshelf.reviews.one_per_book' => true]);
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Review::factory()->for($user)->for($book)->create();

        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 4])
            ->assertSessionHasErrors(['rating' => 'この書籍には既にレビューを投稿済みです。']);
    }

    public function test_comment_required_can_be_enabled_by_config(): void
    {
        config(['bookshelf.reviews.comment_required' => true]);
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $book), ['rating' => 4])
            ->assertSessionHasErrors(['comment' => 'コメントを入力してください。']);
    }

    public function test_owner_can_update_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create(['rating' => 2]);

        $this->actingAs($user)->get(route('reviews.edit', $review))->assertOk();
        $this->actingAs($user)->put(route('reviews.update', $review), ['rating' => 4, 'comment' => '更新'])
            ->assertRedirect(route('books.show', $review->book_id));

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 4, 'comment' => '更新']);
    }

    public function test_owner_can_delete_review_and_likes_are_removed(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();
        $review->likedByUsers()->attach(User::factory()->create());

        $this->actingAs($user)->delete(route('reviews.destroy', $review))->assertRedirect(route('books.show', $review->book_id));

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_other_user_gets_403(): void
    {
        $other = User::factory()->create();
        $review = Review::factory()->create();

        $this->actingAs($other)->get(route('reviews.edit', $review))->assertForbidden();
        $this->actingAs($other)->put(route('reviews.update', $review), ['rating' => 1])->assertForbidden();
        $this->actingAs($other)->delete(route('reviews.destroy', $review))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $book = Book::factory()->create();

        $this->post(route('reviews.store', $book), ['rating' => 3])->assertRedirect(route('login'));
    }
}
