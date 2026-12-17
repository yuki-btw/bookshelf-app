<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Contracts\View\View;

class RankingController extends Controller
{
    public function __invoke(): View
    {
        $rankedBooks = Book::has('reviews', '>=', config('bookshelf.ranking.min_reviews'))
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->orderBy('id')
            ->take(config('bookshelf.ranking.limit'))
            ->get();

        return view('ranking.index', compact('rankedBooks'));
    }
}
