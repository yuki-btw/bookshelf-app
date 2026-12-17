<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\ReadingReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function review(User $user, Book $book, int $rating, ?string $createdAt = null): Review
    {
        return Review::factory()->for($user)->for($book)->create([
            'rating' => $rating,
            'created_at' => $createdAt ?? now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_summary_counts_reviews_unique_books_and_average(): void
    {
        $user = User::factory()->create();
        $bookA = Book::factory()->create();
        $bookB = Book::factory()->create();
        $this->review($user, $bookA, 5);
        $this->review($user, $bookA, 3);
        $this->review($user, $bookB, 4);
        Review::factory()->create(['rating' => 1]);

        $stats = app(ReadingReportService::class)->build($user);

        $this->assertSame(3, $stats['summary']['total_reviews']);
        $this->assertSame(2, $stats['summary']['books_read']);
        $this->assertSame(4.0, $stats['summary']['average_rating']);
    }

    public function test_rating_distribution_is_ordered_from_one_to_five_stars(): void
    {
        $user = User::factory()->create();
        collect([5, 5, 4, 1])->each(fn (int $rating) => $this->review($user, Book::factory()->create(), $rating));

        $distribution = app(ReadingReportService::class)->build($user)['rating_distribution'];

        $this->assertSame([1, 0, 0, 1, 2], $distribution->all());
        $this->assertSame(2, $distribution->max());
    }

    public function test_top_rated_books_are_limited_sorted_and_unique(): void
    {
        $user = User::factory()->create();
        $books = Book::factory()->count(7)->create();
        $books->each(fn (Book $book, int $i) => $this->review($user, $book, 4, now()->subDays($i)->toDateTimeString()));
        $this->review($user, $books[6], 5);
        $this->review($user, Book::factory()->create(), 3);

        $top = app(ReadingReportService::class)->build($user)['top_rated_books'];

        $this->assertCount(5, $top);
        $this->assertSame($books[6]->id, $top[0]['id']);
        $this->assertSame(5, $top[0]['rating']);
        $this->assertSame([$books[6]->id, $books[0]->id, $books[1]->id, $books[2]->id, $books[3]->id], array_column($top, 'id'));
        $this->assertEqualsCanonicalizing(['id', 'title', 'author', 'image_url', 'rating'], array_keys($top[0]));
    }

    public function test_genre_ratings_are_sorted_by_average_then_count(): void
    {
        $user = User::factory()->create();
        [$novel, $tech, $history] = Genre::factory()->count(3)->create();
        $bookA = Book::factory()->create();
        $bookA->genres()->attach([$novel->id, $tech->id]);
        $bookB = Book::factory()->create();
        $bookB->genres()->attach([$tech->id, $history->id]);
        $this->review($user, $bookA, 5);
        $this->review($user, $bookB, 3);

        $ratings = app(ReadingReportService::class)->build($user)['genre_ratings'];

        $this->assertSame([$novel->id, $tech->id, $history->id], array_column($ratings, 'id'));
        $this->assertSame(5.0, $ratings[0]['average_rating']);
        $this->assertSame(4.0, $ratings[1]['average_rating']);
        $this->assertSame(2, $ratings[1]['count']);
    }

    public function test_genre_ratings_are_limited_to_five(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->count(6)->create());
        $this->review($user, $book, 4);

        $this->assertCount(5, app(ReadingReportService::class)->build($user)['genre_ratings']);
    }

    public function test_user_without_reviews_gets_empty_report(): void
    {
        $user = User::factory()->create();

        $stats = app(ReadingReportService::class)->build($user);

        $this->assertSame(0, $stats['summary']['total_reviews']);
        $this->assertSame(0, $stats['summary']['books_read']);
        $this->assertSame(0.0, $stats['summary']['average_rating']);
        $this->assertSame([0, 0, 0, 0, 0], $stats['rating_distribution']->all());
        $this->assertSame([], $stats['top_rated_books']);
        $this->assertSame([], $stats['genre_ratings']);

        $this->actingAs($user)->get(route('reports.index'))->assertOk();
    }

    public function test_report_page_shows_own_statistics_only(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => '自分が高評価した本']);
        $this->review($user, $book, 5);
        $this->review(User::factory()->create(), Book::factory()->create(['title' => '他人の本']), 5);

        $this->actingAs($user)->get(route('reports.index'))
            ->assertOk()->assertSee('自分が高評価した本')->assertDontSee('他人の本');
    }
}
