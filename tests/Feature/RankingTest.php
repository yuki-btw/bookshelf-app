<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_books_are_ordered_by_average_rating_desc(): void
    {
        $low = Book::factory()->create();
        $high = Book::factory()->create();
        Review::factory()->for($low)->create(['rating' => 2]);
        Review::factory()->for($high)->create(['rating' => 5]);

        $this->get(route('ranking.index'))->assertOk()
            ->assertViewHas('rankedBooks', fn ($books) => $books->pluck('id')->all() === [$high->id, $low->id]);
    }

    public function test_ties_are_ordered_by_review_count(): void
    {
        $few = Book::factory()->create();
        $many = Book::factory()->create();
        Review::factory()->for($few)->create(['rating' => 4]);
        Review::factory()->for($many)->count(2)->create(['rating' => 4]);

        $this->get(route('ranking.index'))
            ->assertViewHas('rankedBooks', fn ($books) => $books->first()->id === $many->id);
    }

    public function test_books_without_reviews_are_excluded(): void
    {
        $noReview = Book::factory()->create();
        Review::factory()->create();

        $this->get(route('ranking.index'))
            ->assertViewHas('rankedBooks', fn ($books) => ! $books->contains('id', $noReview->id) && $books->count() === 1);
    }

    public function test_ranking_is_limited_to_ten(): void
    {
        Review::factory()->count(12)->create();

        $this->get(route('ranking.index'))->assertViewHas('rankedBooks', fn ($books) => $books->count() === 10);
    }

    public function test_min_reviews_can_be_changed_by_config(): void
    {
        config(['bookshelf.ranking.min_reviews' => 2]);
        Review::factory()->create();

        $this->get(route('ranking.index'))->assertViewHas('rankedBooks', fn ($books) => $books->isEmpty());
    }
}
