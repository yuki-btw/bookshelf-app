<?php

namespace App\Http\Controllers;

use App\Enums\ReadingPlanStatus;
use App\Http\Requests\StoreReadingPlanRequest;
use App\Http\Requests\UpdateReadingPlanRequest;
use App\Models\Book;
use App\Models\ReadingPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReadingPlanController extends Controller
{
    /**
     * ログインユーザーの読書計画を期日の近い順に表示する。`?status=` で状態を絞り込める。
     *
     * @param  Request  $request  リクエスト
     * @return View 読書計画一覧画面
     */
    public function index(Request $request): View
    {
        $currentStatus = ReadingPlanStatus::tryFrom((string) $request->query('status'))?->value;

        $readingPlans = $request->user()
            ->readingPlans()
            ->with('book')
            ->status($currentStatus)
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();

        return view('reading-plans.index', compact('readingPlans', 'currentStatus'));
    }

    /**
     * 読書計画の作成フォームを表示する。
     *
     * @return View 読書計画作成画面
     */
    public function create(): View
    {
        $books = Book::orderBy('title')->get();

        return view('reading-plans.create', compact('books'));
    }

    /**
     * 読書計画を登録する。
     *
     * @param  StoreReadingPlanRequest  $request  検証済みの入力
     * @return RedirectResponse 読書計画一覧へのリダイレクト
     */
    public function store(StoreReadingPlanRequest $request): RedirectResponse
    {
        $request->user()->readingPlans()->create($request->validated());

        return redirect()->route('reading-plans.index')->with('success', __('messages.reading_plan.created'));
    }

    /**
     * 期日の編集フォームを表示する（所有者かつ編集可能な状態のみ）。
     *
     * @param  ReadingPlan  $plan  編集する計画
     * @return View 読書計画編集画面
     */
    public function edit(ReadingPlan $plan): View
    {
        $this->authorize('update', $plan);

        $readingPlan = $plan->load('book');

        return view('reading-plans.edit', compact('readingPlan'));
    }

    /**
     * 期日を更新する。期限切れの計画を延長した場合は読書中に戻す。
     *
     * @param  UpdateReadingPlanRequest  $request  検証済みの入力
     * @param  ReadingPlan  $plan  更新する計画
     * @return RedirectResponse 読書計画一覧へのリダイレクト
     */
    public function update(UpdateReadingPlanRequest $request, ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('update', $plan);

        $attributes = $request->validated();

        if ($plan->status === ReadingPlanStatus::Expired) {
            $attributes += ['status' => ReadingPlanStatus::InProgress, 'expired_at' => null];
        }

        $plan->update($attributes);

        return redirect()->route('reading-plans.index')->with('success', __('messages.reading_plan.updated'));
    }

    /**
     * 読書計画を削除する（所有者ならどの状態でも可）。
     *
     * @param  ReadingPlan  $plan  削除する計画
     * @return RedirectResponse 読書計画一覧へのリダイレクト
     */
    public function destroy(ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('delete', $plan);

        $plan->delete();

        return redirect()->route('reading-plans.index')->with('success', __('messages.reading_plan.deleted'));
    }

    /**
     * 読書計画を読了にする（読書中・期限切れから）。
     *
     * @param  ReadingPlan  $plan  読了にする計画
     * @return RedirectResponse 読書計画一覧へのリダイレクト
     */
    public function complete(ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('complete', $plan);

        $plan->update(['status' => ReadingPlanStatus::Completed, 'completed_at' => now()]);

        return redirect()->route('reading-plans.index')->with('success', __('messages.reading_plan.completed'));
    }
}
