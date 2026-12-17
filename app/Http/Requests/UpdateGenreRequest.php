<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateGenreRequest extends StoreGenreRequest
{
    protected function uniqueRule(): mixed
    {
        return Rule::unique('genres', 'name')->ignore($this->route('genre'));
    }
}
