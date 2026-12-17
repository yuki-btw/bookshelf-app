<?php

namespace App\Services;

use App\Exceptions\GoogleBooksException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleBooksService
{
    private const ENDPOINT = 'https://www.googleapis.com/books/v1/volumes';

    /**
     * ISBN-13 から Google Books API で書籍情報を取得する。結果は1日キャッシュする。
     *
     * @param  string  $isbn  13桁の ISBN
     * @return array{title: string, author: string, description: string, image_url: string, published_date: string}|null 該当なしの場合は null
     *
     * @throws GoogleBooksException API の通信・応答に失敗した場合
     */
    public function findByIsbn(string $isbn): ?array
    {
        return Cache::remember("isbn:{$isbn}", now()->addDay(), fn () => $this->fetch($isbn));
    }

    /**
     * API を呼び出し、画面で使う形に整形する。
     *
     * @return array{title: string, author: string, description: string, image_url: string, published_date: string}|null
     */
    private function fetch(string $isbn): ?array
    {
        try {
            $response = Http::timeout(5)->get(self::ENDPOINT, [
                'q' => "isbn:{$isbn}",
                'key' => config('services.google_books.key'),
            ]);
        } catch (ConnectionException $e) {
            throw new GoogleBooksException('Google Books API に接続できませんでした。', 0, $e);
        }

        if ($response->failed()) {
            throw new GoogleBooksException('Google Books API がエラーを返しました。');
        }

        $volume = Arr::get($response->json(), 'items.0.volumeInfo');

        if ($volume === null) {
            return null;
        }

        return [
            'title' => (string) Arr::get($volume, 'title', ''),
            'author' => collect(Arr::get($volume, 'authors', []))->implode('、'),
            'description' => (string) Arr::get($volume, 'description', ''),
            'image_url' => Str::replaceFirst('http://', 'https://', (string) Arr::get($volume, 'imageLinks.thumbnail', '')),
            'published_date' => (string) Arr::get($volume, 'publishedDate', ''),
        ];
    }
}
