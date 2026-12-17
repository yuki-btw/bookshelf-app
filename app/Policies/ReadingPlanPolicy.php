<?php

namespace App\Policies;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\User;

class ReadingPlanPolicy
{
    /**
     * 所有者本人だけが閲覧できる。
     */
    public function view(User $user, ReadingPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }

    /**
     * 所有者本人で、かつ編集可能な状態（既定は読書中のみ）の計画だけ更新できる。
     */
    public function update(User $user, ReadingPlan $plan): bool
    {
        return $user->id === $plan->user_id
            && in_array($plan->status->value, config('bookshelf.reading_plans.editable_statuses'), true);
    }

    /**
     * 所有者本人ならどの状態でも削除できる。
     */
    public function delete(User $user, ReadingPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }

    /**
     * 所有者本人で、まだ読了していない計画だけ読了にできる。
     */
    public function complete(User $user, ReadingPlan $plan): bool
    {
        return $user->id === $plan->user_id
            && $plan->status !== ReadingPlanStatus::Completed;
    }
}
