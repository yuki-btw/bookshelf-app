<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_required_data(): void
    {
        $this->seed();

        $this->assertSame(5, User::count());
        $this->assertSame(10, Genre::count());
        $this->assertSame(11, Book::count());
        $this->assertSame(
            ['山田太郎', '鈴木花子', '田中一郎', '佐藤美咲', '高橋健太'],
            User::orderBy('id')->pluck('name')->all()
        );
        $this->assertTrue(Book::pluck('image_url')->every(fn (string $url) => str_starts_with($url, 'https://placehold.co/200x300/e2e8f0/475569?text=')));
    }

    public function test_every_book_has_two_to_four_reviews_with_valid_ratings(): void
    {
        $this->seed();

        Book::withCount('reviews')->get()->each(
            fn (Book $book) => $this->assertTrue($book->reviews_count >= 2 && $book->reviews_count <= 4)
        );
        $this->assertTrue(Review::pluck('rating')->every(fn (int $rating) => $rating >= 1 && $rating <= 5));
    }

    public function test_favorites_and_likes_follow_the_requirements(): void
    {
        $this->seed();

        User::withCount('favoriteBooks')->get()->each(
            fn (User $user) => $this->assertTrue($user->favorite_books_count >= 3 && $user->favorite_books_count <= 5)
        );
        Review::with('likedByUsers')->get()->each(function (Review $review) {
            $this->assertLessThanOrEqual(3, $review->likedByUsers->count());
            $this->assertFalse($review->likedByUsers->contains('id', $review->user_id));
        });
    }

    public function test_reading_plan_seeder_builds_the_scenarios_relative_to_today(): void
    {
        $this->seed();
        $today = Carbon::today();
        $yamada = User::where('email', 'yamada@example.com')->first();

        $plans = ReadingPlan::with('user')->orderBy('id')->get();

        $this->assertCount(6, $plans);
        $this->assertTrue($plans->take(5)->every(fn (ReadingPlan $plan) => $plan->user_id === $yamada->id));
        $this->assertSame([3, 0, -3, 7, -10], $plans->take(5)->map(fn (ReadingPlan $plan) => (int) $today->diffInDays($plan->target_date, false))->all());
        $this->assertSame(ReadingPlanStatus::Completed, $plans[4]->status);
        $this->assertSame(-5, (int) $today->diffInDays($plans[4]->completed_at->startOfDay(), false));
        $this->assertSame('suzuki@example.com', $plans[5]->user->email);
        $this->assertSame(6, $plans->pluck('book_id')->unique()->count());
    }

    public function test_seeders_can_run_twice_for_idempotent_masters(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(GenreSeeder::class);
        $this->seed(GenreSeeder::class);

        $this->assertSame(5, User::count());
        $this->assertSame(10, Genre::count());
    }
}
