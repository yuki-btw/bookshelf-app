<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    /**
     * レビューを投稿する。
     *
     * @param  StoreReviewRequest  $request  検証済みの入力
     * @param  Book  $book  対象の書籍
     * @return RedirectResponse 書籍詳細へのリダイレクト
     */
    public function store(StoreReviewRequest $request, Book $book): RedirectResponse
    {
        $book->reviews()->create($request->validated() + ['user_id' => $request->user()->id]);

        return redirect()->route('books.show', $book)->with('success', __('messages.review.created'));
    }

    /**
     * レビュー編集フォームを表示する（投稿者のみ）。
     *
     * @param  Review  $review  編集するレビュー
     * @return View レビュー編集画面
     */
    public function edit(Review $review): View
    {
        $this->authorize('update', $review);

        $review->load('book');

        return view('reviews.edit', compact('review'));
    }

    /**
     * レビューを更新する（投稿者のみ）。
     *
     * @param  UpdateReviewRequest  $request  検証済みの入力
     * @param  Review  $review  更新するレビュー
     * @return RedirectResponse 書籍詳細へのリダイレクト
     */
    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $review->update($request->validated());

        return redirect()->route('books.show', $review->book_id)->with('success', __('messages.review.updated'));
    }

    /**
     * レビューを削除する（投稿者のみ）。いいねは外部キーの cascade で一緒に消える。
     *
     * @param  Review  $review  削除するレビュー
     * @return RedirectResponse 書籍詳細へのリダイレクト
     */
    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $bookId = $review->book_id;
        $review->delete();

        return redirect()->route('books.show', $bookId)->with('success', __('messages.review.deleted'));
    }
}
