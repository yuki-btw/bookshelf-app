<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->isbn)) {
            $normalized = mb_convert_kana($this->isbn, 'n');
            $this->merge(['isbn' => preg_replace('/[\s\-－ー]/u', '', $normalized)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'digits:13', $this->isbnUniqueRule()],
            'published_date' => $this->publishedDateRules(),
            'description' => ['nullable', 'string', 'max:'.config('bookshelf.books.description_max')],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'genres' => ['required', 'array', 'min:1'],
            'genres.*' => ['integer', 'exists:genres,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'タイトルを入力してください。',
            'title.max' => 'タイトルは255文字以内で入力してください。',
            'author.required' => '著者名を入力してください。',
            'author.max' => '著者名は255文字以内で入力してください。',
            'isbn.required' => 'ISBNを入力してください。',
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
            'isbn.unique' => 'このISBNは既に登録されています。',
            'published_date.required' => '出版日を入力してください。',
            'published_date.date' => '出版日は正しい日付で入力してください。',
            'published_date.before_or_equal' => '出版日は今日以前の日付を入力してください。',
            'description.max' => '説明は'.config('bookshelf.books.description_max').'文字以内で入力してください。',
            'image_url.url' => '画像URLは正しいURL形式で入力してください。',
            'image_url.max' => '画像URLは2048文字以内で入力してください。',
            'genres.required' => 'ジャンルを1つ以上選択してください。',
            'genres.min' => 'ジャンルを1つ以上選択してください。',
            'genres.array' => 'ジャンルを1つ以上選択してください。',
            'genres.*.integer' => '選択されたジャンルが存在しません。',
            'genres.*.exists' => '選択されたジャンルが存在しません。',
        ];
    }

    protected function isbnUniqueRule(): mixed
    {
        return Rule::unique('books', 'isbn');
    }

    /**
     * @return array<int, string>
     */
    protected function publishedDateRules(): array
    {
        $rules = ['required', 'date'];

        if (! config('bookshelf.books.allow_future_published_date')) {
            $rules[] = 'before_or_equal:today';
        }

        return $rules;
    }
}
