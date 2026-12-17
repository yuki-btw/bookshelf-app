<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\StoreBookRequest as WebStoreBookRequest;

/**
 * 公開 API の書籍登録リクエスト。登録者は Sanctum トークンのユーザーになるため、user_id は受け取らない。
 */
class StoreBookRequest extends WebStoreBookRequest {}
