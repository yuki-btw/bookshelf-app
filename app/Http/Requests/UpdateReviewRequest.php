<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class UpdateReviewRequest extends StoreReviewRequest
{
    public function withValidator(Validator $validator): void
    {
        // 更新時は「1人1冊1レビュー」チェックを行わない
    }
}
