<?php

namespace App\Console\Commands;

use App\Services\ReadingPlanBatchService;
use Illuminate\Console\Command;

class ProcessReadingPlans extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reading-plans:process';

    /**
     * @var string
     */
    protected $description = '期日を過ぎた読書計画を期限切れにし、リマインダー通知を送る';

    /**
     * 自動失効 → リマインダーの順に実行し、件数を出力する。
     *
     * @param  ReadingPlanBatchService  $batch  バッチ処理のサービス
     */
    public function handle(ReadingPlanBatchService $batch): int
    {
        $expired = $batch->expireOverdue();
        $notified = $batch->sendReminders();

        $this->info("失効: {$expired}件 / 通知: {$notified}件");

        return self::SUCCESS;
    }
}
