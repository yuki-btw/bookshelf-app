<?php

namespace App\Http\Controllers;

use App\Exceptions\GoogleBooksException;
use App\Http\Requests\IsbnSearchRequest;
use App\Services\GoogleBooksService;
use Illuminate\Http\JsonResponse;

class BookIsbnController extends Controller
{
    /**
     * ISBN から書籍情報を検索して JSON で返す。
     *
     * @param  IsbnSearchRequest  $request  13桁の ISBN を含むリクエスト
     * @param  GoogleBooksService  $googleBooks  Google Books API のクライアント
     * @return JsonResponse 200 と書籍情報／404（該当なし）／503（API 失敗）
     */
    public function __invoke(IsbnSearchRequest $request, GoogleBooksService $googleBooks): JsonResponse
    {
        try {
            $book = $googleBooks->findByIsbn($request->validated('isbn'));
        } catch (GoogleBooksException) {
            return response()->json(['error' => __('messages.isbn.failed')], 503);
        }

        if ($book === null) {
            return response()->json(['error' => __('messages.isbn.not_found')], 404);
        }

        return response()->json($book);
    }
}
