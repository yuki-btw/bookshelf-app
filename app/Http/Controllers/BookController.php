<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    /**
     * 書籍一覧を表示する（新しい順、10件ごとのページネーション）。
     *
     * @return View 書籍一覧画面
     */
    public function index(): View
    {
        $books = Book::with('genres')
            ->withAvg('reviews', 'rating')
            ->latest()
            ->latest('id')
            ->paginate(config('bookshelf.per_page'));

        return view('books.index', compact('books'));
    }

    /**
     * 書籍登録フォームを表示する。
     *
     * @return View 書籍登録画面
     */
    public function create(): View
    {
        $genres = Genre::orderBy('name')->get();

        return view('books.create', compact('genres'));
    }

    /**
     * 書籍を登録し、ジャンルを紐付ける。
     *
     * @param  StoreBookRequest  $request  検証済みの入力
     * @return RedirectResponse 書籍詳細へのリダイレクト
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $book = DB::transaction(function () use ($request) {
            $book = $request->user()->books()->create($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));

            return $book;
        });

        return redirect()->route('books.show', $book)->with('success', __('messages.book.created'));
    }

    /**
     * 書籍詳細を表示する。ログイン中はお気に入り・いいねを先読みして N+1 を避ける。
     *
     * @param  Request  $request  リクエスト
     * @param  Book  $book  表示する書籍
     * @return View 書籍詳細画面
     */
    public function show(Request $request, Book $book): View
    {
        $book->load(['genres', 'reviews' => fn ($query) => $query->latest(), 'reviews.user', 'reviews.likedByUsers']);

        $request->user()?->load(['favoriteBooks', 'likedReviews']);

        return view('books.show', compact('book'));
    }

    /**
     * 書籍編集フォームを表示する（登録者のみ）。
     *
     * @param  Book  $book  編集する書籍
     * @return View 書籍編集画面
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        $book->load('genres');
        $genres = Genre::orderBy('name')->get();
        $bookGenreIds = $book->genres->pluck('id')->all();

        return view('books.edit', compact('book', 'genres', 'bookGenreIds'));
    }

    /**
     * 書籍とジャンルの紐付けを更新する（登録者のみ）。
     *
     * @param  UpdateBookRequest  $request  検証済みの入力
     * @param  Book  $book  更新する書籍
     * @return RedirectResponse 書籍詳細へのリダイレクト
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        DB::transaction(function () use ($request, $book) {
            $book->update($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));
        });

        return redirect()->route('books.show', $book)->with('success', __('messages.book.updated'));
    }

    /**
     * 書籍を削除する（登録者のみ）。関連データはトランザクション内でまとめて削除する。
     *
     * @param  Book  $book  削除する書籍
     * @return RedirectResponse 書籍一覧へのリダイレクト
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        DB::transaction(function () use ($book) {
            $book->genres()->detach();
            $book->delete();
        });

        return redirect()->route('books.index')->with('success', __('messages.book.deleted'));
    }
}
