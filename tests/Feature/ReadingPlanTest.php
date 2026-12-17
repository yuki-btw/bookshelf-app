<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    private function plan(User $user, ReadingPlanStatus $status = ReadingPlanStatus::InProgress, ?Carbon $targetDate = null): ReadingPlan
    {
        return ReadingPlan::factory()->for($user)->create([
            'status' => $status,
            'target_date' => $targetDate ?? Carbon::today()->addDays(5),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->get(route('reading-plans.index'))->assertRedirect(route('login'));
        $this->get(route('reading-plans.create'))->assertRedirect(route('login'));
        $this->post(route('reading-plans.store'), [])->assertRedirect(route('login'));
        $this->get(route('reading-plans.edit', $plan))->assertRedirect(route('login'));
        $this->post(route('reading-plans.complete', $plan))->assertRedirect(route('login'));
        $this->delete(route('reading-plans.destroy', $plan))->assertRedirect(route('login'));
    }

    public function test_index_lists_only_own_plans_ordered_by_target_date(): void
    {
        $user = User::factory()->create();
        $later = $this->plan($user, targetDate: Carbon::today()->addDays(9));
        $sooner = $this->plan($user, targetDate: Carbon::today()->addDays(2));
        $this->plan(User::factory()->create());

        $this->actingAs($user)->get(route('reading-plans.index'))->assertOk()
            ->assertViewHas('readingPlans', fn ($plans) => $plans->pluck('id')->all() === [$sooner->id, $later->id]);
    }

    public function test_index_filters_by_status(): void
    {
        $user = User::factory()->create();
        $inProgress = $this->plan($user);
        $this->plan($user, ReadingPlanStatus::Completed);

        $this->actingAs($user)->get(route('reading-plans.index', ['status' => 'in_progress']))
            ->assertViewHas('currentStatus', 'in_progress')
            ->assertViewHas('readingPlans', fn ($plans) => $plans->pluck('id')->all() === [$inProgress->id]);
    }

    public function test_index_ignores_unknown_status(): void
    {
        $user = User::factory()->create();
        $this->plan($user);
        $this->plan($user, ReadingPlanStatus::Completed);

        $this->actingAs($user)->get(route('reading-plans.index', ['status' => 'bogus']))
            ->assertViewHas('currentStatus', null)
            ->assertViewHas('readingPlans', fn ($plans) => $plans->count() === 2);
    }

    public function test_create_page_lists_books(): void
    {
        $book = Book::factory()->create(['title' => '計画に選べる本']);

        $this->actingAs(User::factory()->create())->get(route('reading-plans.create'))
            ->assertOk()->assertSee('計画に選べる本');
    }

    public function test_user_can_create_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('reading-plans.store'), [
            'book_id' => $book->id,
            'target_date' => Carbon::today()->addDays(3)->toDateString(),
        ])->assertRedirect(route('reading-plans.index'))->assertSessionHas('success', '読書計画を登録しました。');

        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_today_is_accepted_as_target_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reading-plans.store'), [
            'book_id' => Book::factory()->create()->id,
            'target_date' => Carbon::today()->toDateString(),
        ])->assertSessionHasNoErrors();
    }

    public function test_store_validation_messages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reading-plans.store'), [])->assertSessionHasErrors([
            'book_id' => '書籍を選択してください。',
            'target_date' => '期日を入力してください。',
        ]);
        $this->actingAs($user)->post(route('reading-plans.store'), ['book_id' => 9999, 'target_date' => 'x'])
            ->assertSessionHasErrors(['book_id' => '書籍を選択してください。', 'target_date' => '期日は正しい日付で入力してください。']);
        $this->actingAs($user)->post(route('reading-plans.store'), [
            'book_id' => Book::factory()->create()->id,
            'target_date' => Carbon::yesterday()->toDateString(),
        ])->assertSessionHasErrors(['target_date' => '期日は今日以降の日付を入力してください。']);
    }

    public function test_same_book_cannot_have_two_in_progress_plans(): void
    {
        $user = User::factory()->create();
        $existing = $this->plan($user);

        $this->actingAs($user)->post(route('reading-plans.store'), [
            'book_id' => $existing->book_id,
            'target_date' => Carbon::today()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['book_id' => 'この書籍は既に読書中の計画があります。']);
        $this->assertDatabaseCount('reading_plans', 1);
    }

    public function test_same_book_can_be_planned_again_after_completion_or_by_another_user(): void
    {
        $user = User::factory()->create();
        $completed = $this->plan($user, ReadingPlanStatus::Completed);
        $other = $this->plan(User::factory()->create());
        $date = Carbon::today()->addDay()->toDateString();

        $this->actingAs($user)->post(route('reading-plans.store'), ['book_id' => $completed->book_id, 'target_date' => $date])
            ->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('reading-plans.store'), ['book_id' => $other->book_id, 'target_date' => $date])
            ->assertSessionHasNoErrors();
    }

    public function test_owner_can_edit_in_progress_plan(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan($user);

        $this->actingAs($user)->get(route('reading-plans.edit', $plan))->assertOk()->assertSee($plan->book->title);
    }

    public function test_completed_and_expired_plans_cannot_be_edited(): void
    {
        $user = User::factory()->create();
        $completed = $this->plan($user, ReadingPlanStatus::Completed);
        $expired = $this->plan($user, ReadingPlanStatus::Expired);
        $date = ['target_date' => Carbon::today()->addDays(4)->toDateString()];

        $this->actingAs($user)->get(route('reading-plans.edit', $completed))->assertForbidden();
        $this->actingAs($user)->put(route('reading-plans.update', $completed), $date)->assertForbidden();
        $this->actingAs($user)->get(route('reading-plans.edit', $expired))->assertForbidden();
        $this->actingAs($user)->put(route('reading-plans.update', $expired), $date)->assertForbidden();
    }

    public function test_owner_can_change_target_date_only(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan($user);
        $otherBook = Book::factory()->create();
        $newDate = Carbon::today()->addDays(20);

        $this->actingAs($user)->put(route('reading-plans.update', $plan), [
            'target_date' => $newDate->toDateString(),
            'book_id' => $otherBook->id,
        ])->assertRedirect(route('reading-plans.index'))->assertSessionHas('success', '読書計画を更新しました。');

        $plan->refresh();
        $this->assertTrue($plan->target_date->isSameDay($newDate));
        $this->assertNotSame($otherBook->id, $plan->book_id);
    }

    public function test_update_validates_target_date(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan($user);

        $this->actingAs($user)->put(route('reading-plans.update', $plan), [])
            ->assertSessionHasErrors(['target_date' => '期日を入力してください。']);
        $this->actingAs($user)->put(route('reading-plans.update', $plan), ['target_date' => Carbon::yesterday()->toDateString()])
            ->assertSessionHasErrors(['target_date' => '期日は今日以降の日付を入力してください。']);
    }

    public function test_expired_plan_can_be_extended_when_allowed_by_config(): void
    {
        config(['bookshelf.reading_plans.editable_statuses' => ['in_progress', 'expired']]);
        $user = User::factory()->create();
        $plan = $this->plan($user, ReadingPlanStatus::Expired, Carbon::today()->subDays(2));
        $plan->update(['expired_at' => now()]);

        $this->actingAs($user)->put(route('reading-plans.update', $plan), ['target_date' => Carbon::today()->addDays(7)->toDateString()])
            ->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->status);
        $this->assertNull($plan->expired_at);
    }

    public function test_other_users_plan_returns_403(): void
    {
        $other = User::factory()->create();
        $plan = $this->plan(User::factory()->create());

        $this->actingAs($other)->get(route('reading-plans.edit', $plan))->assertForbidden();
        $this->actingAs($other)->put(route('reading-plans.update', $plan), ['target_date' => Carbon::today()->toDateString()])->assertForbidden();
        $this->actingAs($other)->post(route('reading-plans.complete', $plan))->assertForbidden();
        $this->actingAs($other)->delete(route('reading-plans.destroy', $plan))->assertForbidden();
        $this->assertDatabaseHas('reading_plans', ['id' => $plan->id, 'status' => 'in_progress']);
    }

    public function test_in_progress_and_expired_plans_can_be_completed(): void
    {
        $user = User::factory()->create();

        collect([ReadingPlanStatus::InProgress, ReadingPlanStatus::Expired])->each(function (ReadingPlanStatus $status) use ($user) {
            $plan = $this->plan($user, $status);

            $this->actingAs($user)->post(route('reading-plans.complete', $plan))
                ->assertRedirect(route('reading-plans.index'))->assertSessionHas('success', '読了にしました。');

            $plan->refresh();
            $this->assertSame(ReadingPlanStatus::Completed, $plan->status);
            $this->assertNotNull($plan->completed_at);
        });
    }

    public function test_completed_plan_cannot_be_completed_again(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan($user, ReadingPlanStatus::Completed);

        $this->actingAs($user)->post(route('reading-plans.complete', $plan))->assertForbidden();
    }

    public function test_owner_can_delete_plan_in_any_status(): void
    {
        $user = User::factory()->create();

        collect(ReadingPlanStatus::cases())->each(function (ReadingPlanStatus $status) use ($user) {
            $plan = $this->plan($user, $status);

            $this->actingAs($user)->delete(route('reading-plans.destroy', $plan))
                ->assertRedirect(route('reading-plans.index'))->assertSessionHas('success', '読書計画を削除しました。');
            $this->assertDatabaseMissing('reading_plans', ['id' => $plan->id]);
        });
    }

    public function test_deleting_book_removes_its_plans(): void
    {
        $plan = ReadingPlan::factory()->create();

        $plan->book->delete();

        $this->assertDatabaseCount('reading_plans', 0);
    }
}
