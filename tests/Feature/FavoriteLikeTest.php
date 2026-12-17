<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorite_can_be_toggled(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->from('/')->post(route('favorites.toggle', $book))
            ->assertRedirect('/')->assertSessionHas('success', 'お気に入りに追加しました。');
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);

        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertSessionHas('success', 'お気に入りを解除しました。');
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favorites_index_lists_only_own_favorites(): void
    {
        $user = User::factory()->create();
        $mine = Book::factory()->create();
        $other = Book::factory()->create();
        $user->favoriteBooks()->attach($mine);

        $this->actingAs($user)->get(route('favorites.index'))->assertOk()->assertSee($mine->title)->assertDontSee($other->title);
    }

    public function test_guest_cannot_toggle_favorite(): void
    {
        $book = Book::factory()->create();

        $this->post(route('favorites.toggle', $book))->assertRedirect(route('login'));
    }

    public function test_like_can_be_toggled_and_counted(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        $this->actingAs($user)->post(route('reviews.like', $review))->assertSessionHas('success', 'いいねしました。');
        $this->assertSame(1, $review->likedByUsers()->count());

        $this->actingAs($user)->post(route('reviews.like', $review))->assertSessionHas('success', 'いいねを取り消しました。');
        $this->assertSame(0, $review->likedByUsers()->count());
    }

    public function test_own_review_can_be_liked_by_default(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->actingAs($user)->post(route('reviews.like', $review))->assertSessionHas('success');
        $this->assertDatabaseCount('review_likes', 1);
    }

    public function test_own_review_like_can_be_disabled_by_config(): void
    {
        config(['bookshelf.likes.allow_own_review' => false]);
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->actingAs($user)->post(route('reviews.like', $review))
            ->assertSessionHas('error', '自分のレビューにはいいねできません。');
        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_guest_cannot_like(): void
    {
        $review = Review::factory()->create();

        $this->post(route('reviews.like', $review))->assertRedirect(route('login'));
    }
}
