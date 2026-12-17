<?php

namespace Database\Seeders;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReadingPlanSeeder extends Seeder
{
    /**
     * 山田太郎に主要シナリオ5件、鈴木花子に認可確認用1件を投入する。
     * 期日は Carbon::today() 基準で、いつ実行しても同じ挙動になる。
     */
    public function run(): void
    {
        $yamada = User::where('email', 'yamada@example.com')->firstOrFail();
        $suzuki = User::where('email', 'suzuki@example.com')->firstOrFail();
        $books = Book::orderBy('id')->take(6)->get();
        $today = Carbon::today();

        collect([
            [$yamada, $today->copy()->addDays(3), ReadingPlanStatus::InProgress, null],
            [$yamada, $today->copy(), ReadingPlanStatus::InProgress, null],
            [$yamada, $today->copy()->subDays(3), ReadingPlanStatus::InProgress, null],
            [$yamada, $today->copy()->addDays(7), ReadingPlanStatus::InProgress, null],
            [$yamada, $today->copy()->subDays(10), ReadingPlanStatus::Completed, $today->copy()->subDays(5)],
            [$suzuki, $today->copy()->addDays(5), ReadingPlanStatus::InProgress, null],
        ])->each(function (array $plan, int $index) use ($books) {
            [$user, $targetDate, $status, $completedAt] = $plan;

            ReadingPlan::create([
                'user_id' => $user->id,
                'book_id' => $books[$index]->id,
                'target_date' => $targetDate,
                'status' => $status,
                'completed_at' => $completedAt,
            ]);
        });
    }
}
