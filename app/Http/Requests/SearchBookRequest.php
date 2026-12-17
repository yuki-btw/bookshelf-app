<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 書籍一覧の検索・絞り込み・並び替えの条件。
 */
class SearchBookRequest extends FormRequest
{
    /**
     * 並び順の指定値。最初の2つはどちらも「新しい順」として受け付ける。
     *
     * @var array<int, string>
     */
    public const SORTS = ['latest', 'newest', 'oldest', 'title', 'rating'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre' => ['nullable'],
            'sort' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keyword.max' => 'キーワードは255文字以内で入力してください。',
        ];
    }

    /**
     * 検索キーワード（空は null）。
     */
    public function keyword(): ?string
    {
        $keyword = $this->validated('keyword');

        return filled($keyword) ? $keyword : null;
    }

    /**
     * 絞り込むジャンルの ID（未指定は null）。
     */
    public function genreId(): ?int
    {
        $genre = $this->validated('genre');

        return is_numeric($genre) ? (int) $genre : null;
    }

    /**
     * 並び順。未指定・不正な値は新しい順（latest）にする。
     */
    public function sortKey(): string
    {
        $sort = $this->validated('sort');

        return in_array($sort, self::SORTS, true) ? $sort : 'latest';
    }
}
