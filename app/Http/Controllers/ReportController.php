<?php

namespace App\Http\Controllers;

use App\Services\ReadingReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * ログインユーザーのマイ読書レポートを表示する。
     *
     * @param  Request  $request  リクエスト
     * @param  ReadingReportService  $reportService  集計サービス
     * @return View マイ読書レポート画面
     */
    public function __invoke(Request $request, ReadingReportService $reportService): View
    {
        $stats = $reportService->build($request->user());

        return view('reports.index', compact('stats'));
    }
}
