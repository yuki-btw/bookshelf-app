<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexBookRequest;
use App\Http\Requests\Api\StoreBookRequest;
use App\Http\Requests\Api\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    /**
     * 書籍一覧を JSON で返す（検索・ジャンル絞り込み・ページネーション対応）。
     *
     * @param  IndexBookRequest  $request  検証済みのクエリ
     * @return AnonymousResourceCollection 書籍の一覧
     */
    public function index(IndexBookRequest $request): AnonymousResourceCollection
    {
        $keyword = $request->validated('keyword');
        $genreId = $request->validated('genre_id');

        $books = Book::with(['genres', 'user'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when($keyword, fn ($query) => $query->where(function ($query) use ($keyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            }))
            ->when($genreId, fn ($query) => $query->whereHas('genres', fn ($query) => $query->where('genres.id', $genreId)))
            ->latest()
            ->latest('id')
            ->paginate($request->validated('per_page') ?? config('bookshelf.api.per_page'));

        return BookResource::collection($books);
    }

    /**
     * 書籍詳細（ジャンル・レビュー込み）を JSON で返す。
     *
     * @param  Book  $book  対象の書籍
     * @return BookResource 書籍の詳細
     */
    public function show(Book $book): BookResource
    {
        return new BookResource($this->loadDetails($book));
    }

    /**
     * 書籍を登録する（Sanctum 認証必須。登録者はトークンのユーザー）。
     *
     * @param  StoreBookRequest  $request  検証済みの入力
     * @return JsonResponse 201 と登録した書籍
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = DB::transaction(function () use ($request) {
            $book = $request->user()->books()->create($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));

            return $book;
        });

        return (new BookResource($this->loadDetails($book)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 書籍を更新する（Sanctum 認証＋登録者本人のみ）。
     *
     * @param  UpdateBookRequest  $request  検証済みの入力
     * @param  Book  $book  更新する書籍
     * @return BookResource 更新後の書籍
     */
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->authorize('update', $book);

        DB::transaction(function () use ($request, $book) {
            $book->update($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));
        });

        return new BookResource($this->loadDetails($book));
    }

    /**
     * 書籍を削除する（Sanctum 認証＋登録者本人のみ）。
     *
     * @param  Book  $book  削除する書籍
     * @return JsonResponse 204
     */
    public function destroy(Book $book): JsonResponse
    {
        $this->authorize('delete', $book);

        DB::transaction(function () use ($book) {
            $book->genres()->detach();
            $book->delete();
        });

        return response()->json(null, 204);
    }

    private function loadDetails(Book $book): Book
    {
        return $book
            ->load(['genres', 'user', 'reviews' => fn ($query) => $query->latest(), 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');
    }
}
