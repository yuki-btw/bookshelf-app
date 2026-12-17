<?php

namespace App\Services;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Notifications\ReadingPlanReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReadingPlanBatchService
{
    /**
     * 期日を過ぎた読書中の計画を、期限切れに自動で切り替える。
     *
     * @return int 失効させた件数
     */
    public function expireOverdue(): int
    {
        return DB::transaction(fn () => ReadingPlan::inProgress()
            ->whereDate('target_date', '<', Carbon::today())
            ->update([
                'status' => ReadingPlanStatus::Expired->value,
                'expired_at' => now(),
            ]));
    }

    /**
     * 3つのタイミング（期日の3日前・当日・期日の3日後）のリマインダーを送る。
     * 同じ計画・同じタイミングの通知は一度しか送らない。
     *
     * @return int 送信した通知の件数
     */
    public function sendReminders(): int
    {
        $today = Carbon::today();

        return collect([
            [ReadingPlanReminder::THREE_DAYS_BEFORE, ReadingPlanStatus::InProgress, $today->copy()->addDays(config('bookshelf.reading_plans.reminder_days_before'))],
            [ReadingPlanReminder::ON_DUE_DATE, ReadingPlanStatus::InProgress, $today],
            [ReadingPlanReminder::THREE_DAYS_AFTER, ReadingPlanStatus::Expired, $today->copy()->subDays(config('bookshelf.reading_plans.reengage_days_after'))],
        ])->sum(fn (array $target) => $this->sendTo(...$target));
    }

    /**
     * 条件に合う計画の所有者へ、まだ送っていない通知を送る。
     *
     * @param  string  $timing  通知のタイミング
     * @param  ReadingPlanStatus  $status  対象の状態
     * @param  Carbon  $targetDate  対象の期日
     * @return int 送信した件数
     */
    private function sendTo(string $timing, ReadingPlanStatus $status, Carbon $targetDate): int
    {
        return ReadingPlan::with(['user', 'book'])
            ->status($status->value)
            ->dueOn($targetDate)
            ->get()
            ->reject(fn (ReadingPlan $plan) => $this->alreadyNotified($plan, $timing))
            ->each(fn (ReadingPlan $plan) => $plan->user->notify(new ReadingPlanReminder($plan, $timing)))
            ->count();
    }

    /**
     * 同じ計画・同じタイミングの通知が既にあるか。
     */
    private function alreadyNotified(ReadingPlan $plan, string $timing): bool
    {
        return $plan->user->notifications()
            ->where('type', ReadingPlanReminder::class)
            ->where('data->reading_plan_id', $plan->id)
            ->where('data->timing', $timing)
            ->exists();
    }
}
