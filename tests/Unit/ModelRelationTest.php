<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ModelRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_relations_have_expected_types(): void
    {
        $user = new User;

        $this->assertInstanceOf(HasMany::class, $user->books());
        $this->assertInstanceOf(HasMany::class, $user->reviews());
        $this->assertInstanceOf(BelongsToMany::class, $user->favoriteBooks());
        $this->assertInstanceOf(BelongsToMany::class, $user->likedReviews());
    }

    public function test_book_relations_have_expected_types(): void
    {
        $book = new Book;

        $this->assertInstanceOf(BelongsTo::class, $book->user());
        $this->assertInstanceOf(BelongsToMany::class, $book->genres());
        $this->assertInstanceOf(HasMany::class, $book->reviews());
        $this->assertInstanceOf(BelongsToMany::class, $book->favoritedByUsers());
    }

    public function test_genre_and_review_relations_have_expected_types(): void
    {
        $this->assertInstanceOf(BelongsToMany::class, (new Genre)->books());
        $this->assertInstanceOf(BelongsTo::class, (new Review)->user());
        $this->assertInstanceOf(BelongsTo::class, (new Review)->book());
        $this->assertInstanceOf(BelongsToMany::class, (new Review)->likedByUsers());
    }

    public function test_user_can_get_related_records(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $review = Review::factory()->for($user)->for($book)->create();
        $user->favoriteBooks()->attach($book);
        $user->likedReviews()->attach($review);

        $this->assertTrue($user->books->contains($book));
        $this->assertTrue($user->reviews->contains($review));
        $this->assertTrue($user->favoriteBooks->contains($book));
        $this->assertTrue($user->likedReviews->contains($review));
        $this->assertTrue($book->favoritedByUsers->contains($user));
        $this->assertTrue($review->likedByUsers->contains($user));
        $this->assertTrue($book->user->is($user));
        $this->assertTrue($review->book->is($book));
    }

    public function test_book_genres_are_linked_both_ways(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);

        $this->assertTrue($book->genres->contains($genre));
        $this->assertTrue($genre->books->contains($book));
    }

    public function test_published_date_is_cast_to_date(): void
    {
        $book = Book::factory()->create(['published_date' => '2020-01-02']);

        $this->assertInstanceOf(Carbon::class, $book->published_date);
        $this->assertSame('2020-01-02', $book->published_date->format('Y-m-d'));
    }

    public function test_review_rating_is_cast_to_integer(): void
    {
        $review = Review::factory()->create(['rating' => '4']);

        $this->assertSame(4, $review->rating);
    }
}
