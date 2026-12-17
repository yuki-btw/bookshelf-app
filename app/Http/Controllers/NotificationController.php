<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * ログインユーザーの通知を新しい順に表示する。
     *
     * @param  Request  $request  リクエスト
     * @return View 通知一覧画面
     */
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    /**
     * 自分の通知を既読にする。他人の通知は 404 になる。
     *
     * @param  Request  $request  リクエスト
     * @param  string  $id  通知の ID
     * @return RedirectResponse 元の画面へのリダイレクト
     */
    public function read(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back()->with('success', __('messages.notification.read'));
    }
}
