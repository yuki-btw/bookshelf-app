<?php

namespace Tests\Unit;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_enum_labels_and_badge_classes(): void
    {
        $this->assertSame('読書中', ReadingPlanStatus::InProgress->label());
        $this->assertSame('読了', ReadingPlanStatus::Completed->label());
        $this->assertSame('期限切れ', ReadingPlanStatus::Expired->label());
        $this->assertSame('bg-blue-100 text-blue-800', ReadingPlanStatus::InProgress->badgeClass());
        $this->assertSame('bg-green-100 text-green-800', ReadingPlanStatus::Completed->badgeClass());
        $this->assertSame('bg-gray-100 text-gray-800', ReadingPlanStatus::Expired->badgeClass());
    }

    public function test_casts(): void
    {
        $plan = ReadingPlan::factory()->create(['completed_at' => now(), 'expired_at' => now()]);

        $this->assertInstanceOf(ReadingPlanStatus::class, $plan->status);
        $this->assertInstanceOf(Carbon::class, $plan->target_date);
        $this->assertInstanceOf(Carbon::class, $plan->completed_at);
        $this->assertInstanceOf(Carbon::class, $plan->expired_at);
    }

    public function test_relations(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->assertTrue($plan->user->readingPlans->contains($plan));
        $this->assertTrue($plan->book->readingPlans->contains($plan));
    }

    public function test_scopes(): void
    {
        $inProgress = ReadingPlan::factory()->create(['target_date' => Carbon::today()->addDays(3)]);
        $expired = ReadingPlan::factory()->create(['status' => ReadingPlanStatus::Expired, 'target_date' => Carbon::today()]);

        $this->assertSame([$inProgress->id], ReadingPlan::inProgress()->pluck('id')->all());
        $this->assertSame([$expired->id], ReadingPlan::status('expired')->pluck('id')->all());
        $this->assertCount(2, ReadingPlan::status(null)->get());
        $this->assertCount(2, ReadingPlan::status('bogus')->get());
        $this->assertSame([$inProgress->id], ReadingPlan::dueOn(Carbon::today()->addDays(3))->pluck('id')->all());
    }
}
