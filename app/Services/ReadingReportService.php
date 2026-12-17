<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

class ReadingReportService
{
    /**
     * ユーザー自身のレビューから、マイ読書レポートの統計を集計する。
     *
     * 評価分布は、キー 0〜4 が星 1〜5 に対応するコレクション（Blade が `$index + 1` を星の数として使うため）。
     *
     * @param  User  $user  対象のユーザー
     * @return array{
     *     summary: array{total_reviews: int, books_read: int, average_rating: float},
     *     rating_distribution: Collection<int, int>,
     *     top_rated_books: array<int, array{id: int, title: string, author: string, image_url: string|null, rating: int}>,
     *     genre_ratings: array<int, array{id: int, name: string, average_rating: float, count: int}>
     * }
     */
    public function build(User $user): array
    {
        $reviews = $user->reviews()->with('book.genres')->get();

        return [
            'summary' => $this->summary($reviews),
            'rating_distribution' => $this->ratingDistribution($reviews),
            'top_rated_books' => $this->topRatedBooks($reviews),
            'genre_ratings' => $this->genreRatings($reviews),
        ];
    }

    /**
     * 総レビュー数・レビューした書籍数（重複なし）・平均評価（0件は 0）。
     *
     * @param  Collection<int, Review>  $reviews
     * @return array{total_reviews: int, books_read: int, average_rating: float}
     */
    private function summary(Collection $reviews): array
    {
        return [
            'total_reviews' => $reviews->count(),
            'books_read' => $reviews->pluck('book_id')->unique()->count(),
            'average_rating' => $reviews->isEmpty() ? 0.0 : round((float) $reviews->avg('rating'), 1),
        ];
    }

    /**
     * 星 1〜5 ごとの件数。
     *
     * @param  Collection<int, Review>  $reviews
     * @return Collection<int, int>
     */
    private function ratingDistribution(Collection $reviews): Collection
    {
        $countsByRating = $reviews->countBy('rating');

        return collect(range(1, 5))->map(fn (int $rating) => $countsByRating->get($rating, 0));
    }

    /**
     * 評価4以上の書籍を、評価の高い順（同点は新しい順）に最大5件。同じ書籍は最高評価の1件だけ。
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<int, array{id: int, title: string, author: string, image_url: string|null, rating: int}>
     */
    private function topRatedBooks(Collection $reviews): array
    {
        return $reviews
            ->where('rating', '>=', 4)
            ->sort(fn (Review $a, Review $b) => [$b->rating, $b->created_at] <=> [$a->rating, $a->created_at])
            ->unique('book_id')
            ->take(5)
            ->map(fn (Review $review) => [
                'id' => $review->book->id,
                'title' => $review->book->title,
                'author' => $review->book->author,
                'image_url' => $review->book->image_url,
                'rating' => $review->rating,
            ])
            ->values()
            ->all();
    }

    /**
     * ジャンル別の平均評価と件数を、平均の高い順（同点は件数の多い順）に最大5件。
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<int, array{id: int, name: string, average_rating: float, count: int}>
     */
    private function genreRatings(Collection $reviews): array
    {
        return $reviews
            ->flatMap(fn (Review $review) => $review->book->genres->map(fn ($genre) => [
                'genre' => $genre,
                'rating' => $review->rating,
            ]))
            ->groupBy(fn (array $row) => $row['genre']->id)
            ->map(fn (Collection $rows) => [
                'id' => $rows->first()['genre']->id,
                'name' => $rows->first()['genre']->name,
                'average_rating' => round((float) $rows->avg('rating'), 1),
                'count' => $rows->count(),
            ])
            ->sort(fn (array $a, array $b) => [$b['average_rating'], $b['count']] <=> [$a['average_rating'], $a['count']])
            ->take(5)
            ->values()
            ->all();
    }
}
