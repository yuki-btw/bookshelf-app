<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * ログインユーザーのお気に入り書籍を表示する。
     *
     * @param  Request  $request  リクエスト
     * @return View お気に入り一覧画面
     */
    public function index(Request $request): View
    {
        $books = $request->user()
            ->favoriteBooks()
            ->with('genres')
            ->withAvg('reviews', 'rating')
            ->latest('favorites.created_at')
            ->paginate(config('bookshelf.per_page'));

        return view('favorites.index', compact('books'));
    }

    /**
     * お気に入りの追加・解除を切り替える。
     *
     * @param  Request  $request  リクエスト
     * @param  Book  $book  対象の書籍
     * @return RedirectResponse 元の画面へのリダイレクト
     */
    public function toggle(Request $request, Book $book): RedirectResponse
    {
        $result = $request->user()->favoriteBooks()->toggle($book->id);

        $message = count($result['attached']) > 0
            ? __('messages.favorite.added')
            : __('messages.favorite.removed');

        return back()->with('success', $message);
    }
}
