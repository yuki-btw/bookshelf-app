<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GenreController extends Controller
{
    /**
     * ジャンル一覧を書籍数つきで表示する。
     *
     * @return View ジャンル一覧画面
     */
    public function index(): View
    {
        $genres = Genre::withCount('books')->orderBy('id')->get();

        return view('genres.index', compact('genres'));
    }

    public function create(): View
    {
        return view('genres.create');
    }

    /**
     * ジャンルを登録する。
     *
     * @param  StoreGenreRequest  $request  検証済みの入力
     * @return RedirectResponse ジャンル一覧へのリダイレクト
     */
    public function store(StoreGenreRequest $request): RedirectResponse
    {
        Genre::create($request->validated());

        return redirect()->route('genres.index')->with('success', __('messages.genre.created'));
    }

    /**
     * ジャンルに紐づく書籍を表示する。
     *
     * @param  Genre  $genre  対象のジャンル
     * @return View ジャンル詳細画面
     */
    public function show(Genre $genre): View
    {
        $books = $genre->books()
            ->with('genres')
            ->latest('books.created_at')
            ->paginate(config('bookshelf.per_page'));

        return view('genres.show', compact('genre', 'books'));
    }

    public function edit(Genre $genre): View
    {
        return view('genres.edit', compact('genre'));
    }

    /**
     * ジャンル名を更新する。
     *
     * @param  UpdateGenreRequest  $request  検証済みの入力
     * @param  Genre  $genre  更新するジャンル
     * @return RedirectResponse ジャンル一覧へのリダイレクト
     */
    public function update(UpdateGenreRequest $request, Genre $genre): RedirectResponse
    {
        $genre->update($request->validated());

        return redirect()->route('genres.index')->with('success', __('messages.genre.updated'));
    }

    /**
     * ジャンルを削除する。書籍が紐付いている場合は削除せずエラーを返す。
     *
     * @param  Genre  $genre  削除するジャンル
     * @return RedirectResponse ジャンル一覧へのリダイレクト
     */
    public function destroy(Genre $genre): RedirectResponse
    {
        if ($genre->books()->exists()) {
            return redirect()->route('genres.index')->with('error', __('messages.genre.in_use'));
        }

        $genre->delete();

        return redirect()->route('genres.index')->with('success', __('messages.genre.deleted'));
    }
}
