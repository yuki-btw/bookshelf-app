<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateBookRequest extends StoreBookRequest
{
    protected function isbnUniqueRule(): mixed
    {
        return Rule::unique('books', 'isbn')->ignore($this->route('book'));
    }
}
