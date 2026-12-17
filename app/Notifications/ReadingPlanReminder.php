<?php

namespace App\Notifications;

use App\Models\ReadingPlan;
use Illuminate\Notifications\Notification;

class ReadingPlanReminder extends Notification
{
    public const THREE_DAYS_BEFORE = 'three_days_before';

    public const ON_DUE_DATE = 'on_due_date';

    public const THREE_DAYS_AFTER = 'three_days_after';

    /**
     * @param  ReadingPlan  $plan  通知の対象の読書計画（book を読み込み済みであること）
     * @param  string  $timing  通知のタイミング（本クラスの定数）
     */
    public function __construct(private readonly ReadingPlan $plan, private readonly string $timing) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * データベースに保存する通知の内容。
     *
     * @return array{title: string, body: string, timing: string, reading_plan_id: int, book_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->plan->book->title;
        $daysBefore = config('bookshelf.reading_plans.reminder_days_before');
        $daysAfter = config('bookshelf.reading_plans.reengage_days_after');

        [$title, $body] = match ($this->timing) {
            self::THREE_DAYS_BEFORE => [
                "期日まであと{$daysBefore}日です",
                "「{$bookTitle}」の読書期日は{$this->plan->target_date->format('n月j日')}です。",
            ],
            self::ON_DUE_DATE => [
                '今日が期日です',
                "「{$bookTitle}」の読書期日は今日です。",
            ],
            default => [
                "期日から{$daysAfter}日経ちました",
                "「{$bookTitle}」の期日が過ぎています。新しい計画を立てて読書を再開しましょう。",
            ],
        };

        return [
            'title' => $title,
            'body' => $body,
            'timing' => $this->timing,
            'reading_plan_id' => $this->plan->id,
            'book_id' => $this->plan->book_id,
        ];
    }
}
