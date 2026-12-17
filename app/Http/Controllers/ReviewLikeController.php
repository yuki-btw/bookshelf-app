<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{
    /**
     * レビューへのいいねを切り替える。設定で自分のレビューへのいいねを禁止できる。
     *
     * @param  Request  $request  リクエスト
     * @param  Review  $review  対象のレビュー
     * @return RedirectResponse 元の画面へのリダイレクト
     */
    public function __invoke(Request $request, Review $review): RedirectResponse
    {
        $user = $request->user();

        if (! config('bookshelf.likes.allow_own_review') && $review->user_id === $user->id) {
            return back()->with('error', __('messages.like.own_review'));
        }

        $result = $user->likedReviews()->toggle($review->id);

        $message = count($result['attached']) > 0
            ? __('messages.like.added')
            : __('messages.like.removed');

        return back()->with('success', $message);
    }
}
