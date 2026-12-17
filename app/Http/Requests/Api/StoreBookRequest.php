<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\StoreBookRequest as WebStoreBookRequest;

class StoreBookRequest extends WebStoreBookRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'user_id.required' => '登録者IDを指定してください。',
            'user_id.integer' => '登録者IDは整数で指定してください。',
            'user_id.exists' => '指定された登録者は存在しません。',
        ];
    }
}
