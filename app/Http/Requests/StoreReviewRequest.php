<?php

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreReviewRequest extends FormRequest
{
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
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => [
                config('bookshelf.reviews.comment_required') ? 'required' : 'nullable',
                'string',
                'max:'.config('bookshelf.reviews.comment_max'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => '評価を選択してください。',
            'rating.integer' => '評価は1〜5の範囲で選択してください。',
            'rating.between' => '評価は1〜5の範囲で選択してください。',
            'comment.required' => 'コメントを入力してください。',
            'comment.max' => 'コメントは'.config('bookshelf.reviews.comment_max').'文字以内で入力してください。',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $book = $this->route('book');

            if (
                config('bookshelf.reviews.one_per_book')
                && $book instanceof Book
                && $book->reviews()->where('user_id', $this->user()->id)->exists()
            ) {
                $validator->errors()->add('rating', __('messages.review.already_posted'));
            }
        });
    }
}
