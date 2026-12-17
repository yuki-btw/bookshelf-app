<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\ReadingPlanReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingPlanBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2027, 1, 20, 9, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function plan(int $daysFromToday, ReadingPlanStatus $status = ReadingPlanStatus::InProgress, ?User $user = null, string $title = '対象の本'): ReadingPlan
    {
        return ReadingPlan::factory()
            ->for($user ?? User::factory()->create())
            ->for(Book::factory()->create(['title' => $title]))
            ->create([
                'status' => $status,
                'target_date' => Carbon::today()->addDays($daysFromToday),
            ]);
    }

    public function test_overdue_in_progress_plans_are_expired(): void
    {
        $overdue = $this->plan(-1);
        $this->plan(0);
        $this->plan(3);
        $this->plan(-5, ReadingPlanStatus::Completed);

        $this->artisan('reading-plans:process')->assertSuccessful();

        $overdue->refresh();
        $this->assertSame(ReadingPlanStatus::Expired, $overdue->status);
        $this->assertTrue($overdue->expired_at->equalTo(now()));
        $this->assertSame(1, ReadingPlan::where('status', 'expired')->count());
        $this->assertSame(1, ReadingPlan::where('status', 'completed')->count());
    }

    public function test_command_prints_counts(): void
    {
        $this->plan(-1);
        $this->plan(3);

        $this->artisan('reading-plans:process')->expectsOutput('失効: 1件 / 通知: 1件')->assertSuccessful();
    }

    public function test_three_days_before_reminder(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan(3, user: $user, title: '三日前の本');

        $this->artisan('reading-plans:process');

        $notification = $user->notifications()->sole();
        $this->assertSame(ReadingPlanReminder::class, $notification->type);
        $this->assertSame('期日まであと3日です', $notification->data['title']);
        $this->assertSame('「三日前の本」の読書期日は1月23日です。', $notification->data['body']);
        $this->assertSame('three_days_before', $notification->data['timing']);
        $this->assertSame($plan->id, $notification->data['reading_plan_id']);
        $this->assertSame($plan->book_id, $notification->data['book_id']);
    }

    public function test_on_due_date_reminder(): void
    {
        $user = User::factory()->create();
        $this->plan(0, user: $user, title: '当日の本');

        $this->artisan('reading-plans:process');

        $notification = $user->notifications()->sole();
        $this->assertSame('今日が期日です', $notification->data['title']);
        $this->assertSame('「当日の本」の読書期日は今日です。', $notification->data['body']);
        $this->assertSame('on_due_date', $notification->data['timing']);
    }

    public function test_three_days_after_reminder_follows_auto_expiration_in_the_same_run(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan(-3, user: $user, title: '三日後の本');

        $this->artisan('reading-plans:process')->expectsOutput('失効: 1件 / 通知: 1件');

        $this->assertSame(ReadingPlanStatus::Expired, $plan->refresh()->status);
        $notification = $user->notifications()->sole();
        $this->assertSame('期日から3日経ちました', $notification->data['title']);
        $this->assertSame('「三日後の本」の期日が過ぎています。新しい計画を立てて読書を再開しましょう。', $notification->data['body']);
        $this->assertSame('three_days_after', $notification->data['timing']);
    }

    public function test_plans_outside_the_timings_get_no_notification(): void
    {
        $user = User::factory()->create();
        $this->plan(7, user: $user);
        $this->plan(1, user: $user);
        $this->plan(-2, user: $user);
        $this->plan(0, ReadingPlanStatus::Completed, $user);
        $this->plan(3, ReadingPlanStatus::Completed, $user);
        $this->plan(-3, ReadingPlanStatus::Completed, $user);

        $this->artisan('reading-plans:process');

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_same_notification_is_not_sent_twice(): void
    {
        $user = User::factory()->create();
        $this->plan(3, user: $user);
        $this->plan(0, user: $user);

        $this->artisan('reading-plans:process')->expectsOutput('失効: 0件 / 通知: 2件');
        $this->artisan('reading-plans:process')->expectsOutput('失効: 0件 / 通知: 0件');

        $this->assertSame(2, $user->notifications()->count());
    }

    public function test_reminder_days_follow_config(): void
    {
        config(['bookshelf.reading_plans.reminder_days_before' => 5]);
        $user = User::factory()->create();
        $this->plan(5, user: $user);
        $this->plan(3, user: $user);

        $this->artisan('reading-plans:process');

        $this->assertSame(['期日まであと5日です'], $user->notifications->pluck('data.title')->all());
    }

    public function test_batch_is_scheduled_daily_at_configured_time(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'reading-plans:process'));

        $this->assertNotNull($event);
        $this->assertSame('0 9 * * *', $event->expression);
    }
}
