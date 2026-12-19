# BookShelf 書籍レビューアプリ

COACHTECH の模擬案件として制作した、書籍レビューアプリケーション「BookShelf」です。
ユーザーは書籍を登録・閲覧し、レビューの投稿やお気に入り登録ができます。ジャンルによる分類、レビューへのいいね、平均評価に基づくランキングに加え、外部アプリケーション向けの公開 API（JSON）も提供します。

## 概要

### 基本機能
- 会員登録・ログイン・ログアウト（Laravel Fortify）
- 書籍の登録・閲覧・編集・削除（登録者本人のみ編集・削除可）
- レビューの投稿・編集・削除（投稿者本人のみ編集・削除可）、レビューへのいいね
- お気に入り（書籍）の追加・解除と一覧
- ジャンル管理（紐付く書籍があるジャンルは削除不可）
- 平均評価によるランキング（TOP10）
- 公開 API（書籍の一覧・詳細・登録・更新・削除）

### 応用機能
- 書籍の検索・絞り込み・並び替え（キーワード／ジャンル／新しい順・古い順・タイトル順・評価順）
- ISBN 検索（Google Books API から書籍情報を自動入力）
- マイ読書レポート（レビュー数・評価分布・高評価書籍 TOP5・ジャンル別評価 TOP5）
- 読書計画（読書中／読了／期限切れ）と、日次バッチによる自動失効・リマインダー通知
- 公開 API の書き込み系エンドポイントに Laravel Sanctum のトークン認証・認可を追加

## 使用技術

| 項目 | 内容 |
|---|---|
| 言語 / フレームワーク | PHP 8.5 / Laravel 10.x |
| データベース | MySQL 8.4 |
| 認証 | Laravel Fortify（Web）、Laravel Sanctum（API トークン） |
| フロントエンド | Blade / Vite / Tailwind CSS ^3.4 / @tailwindcss/forms / Alpine.js |
| 開発環境 | Docker / Laravel Sail / phpMyAdmin |
| 外部 API | Google Books API |
| コード整形 / テスト | Laravel Pint / PHPUnit |

## 開発環境 URL

| 用途 | URL |
|---|---|
| アプリケーション | http://localhost/ |
| phpMyAdmin | http://localhost:8080/ |

## 環境構築手順

前提：Docker（Docker Desktop など）が使えること。Windows の場合は WSL2 上の Linux ファイルシステム（`/home/...`）にクローンすることを推奨します（`/mnt/c` 配下は極端に遅くなります）。

```bash
# 1. リポジトリを取得
git clone https://github.com/yuki-btw/bookshelf-app.git
cd bookshelf-app

# 2. 環境変数ファイルを作成
cp .env.example .env

# 3. PHP の依存パッケージをインストール（Sail 用のコンテナで実行）
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest \
  composer install --ignore-platform-reqs

# 4. Sail を起動（初回はイメージのビルドに数分かかります）
./vendor/bin/sail up -d

# 5. 以降のコマンドを短くするためのエイリアス（任意。以降は sail と書きます）
alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'

# 6. アプリケーションキーを生成
sail artisan key:generate

# 7. フロントエンドをビルド
sail npm install
sail npm run build

# 8. テーブル作成と初期データの投入
sail artisan migrate:fresh --seed
```

起動後、http://localhost/ にアクセスしてください。

補足：
- DB 接続情報は `.env` の `DB_HOST=mysql` / `DB_DATABASE=laravel` / `DB_USERNAME=sail` / `DB_PASSWORD=password` です（`.env.example` に設定済み）。
- Apple Silicon の Mac で `no matching manifest for linux/arm64/v8` が出る場合は、`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を追加してください。
- ポートが使用中の場合は `.env` に `APP_PORT=8081`、`FORWARD_DB_PORT=3307`、`FORWARD_PHPMYADMIN_PORT=8082` のように指定してください。
- 開発中にスタイルを変更する場合は `sail npm run dev` を起動したままにします（通常の動作確認は `sail npm run build` 済みで問題ありません）。

### 動作確認用アカウント（Seeder）

| 名前 | メールアドレス | パスワード |
|---|---|---|
| 山田太郎 | yamada@example.com | password |
| 鈴木花子 | suzuki@example.com | password |
| 田中一郎 | tanaka@example.com | password |
| 佐藤美咲 | sato@example.com | password |
| 高橋健太 | takahashi@example.com | password |

- 書籍 11 冊の登録者はランダムです。書籍詳細に「編集」「削除」ボタンが出るアカウントが、その書籍の登録者です（別のアカウントでは 403 になります）。
- 読書計画は山田太郎に 5 件、鈴木花子に 1 件（ID 6。山田太郎で `/reading-plans/6/edit` を開くと 403）投入されます。

## テスト・コード整形

```bash
sail artisan test                 # テストの実行
sail artisan test --coverage      # カバレッジ付き（Xdebug が必要）
sail bin pint --test              # コード整形の確認
```

カバレッジを測る場合は、`SAIL_XDEBUG_MODE=coverage sail artisan test --coverage` のように Xdebug のモードを指定します。外部 API（Google Books）のテストは `Http::fake()` でモックしているため、API キーなしで実行できます。

## 日次バッチ（読書計画）

`reading-plans:process` を毎日 9:00 に実行します（`app/Console/Kernel.php` の Schedule）。

1. 期日を過ぎた「読書中」の計画を「期限切れ」に自動で切り替える
2. 次のタイミングでリマインダー通知を送る（同じ計画・同じタイミングは 1 回だけ）
   - 期日の 3 日前（読書中）／期日当日（読書中）／期日の 3 日後（期限切れ）

手動で実行して動作を確認できます。

```bash
sail artisan reading-plans:process
# 失効: 1件 / 通知: 3件
```

定期実行を有効にする場合は、cron で `php artisan schedule:run` を毎分実行するか、開発中は `sail artisan schedule:work` を起動します。

## ISBN 検索（Google Books API）

書籍登録画面の「ISBN 検索」は Google Books API を使います。API キーは任意です（未設定でも利用できますが、利用回数に制限がかかる場合があります）。

```dotenv
# .env
GOOGLE_BOOKS_API_KEY=取得したキー
```

## 公開 API

ベース URL：`http://localhost/api/v1`

| メソッド | パス | 概要 | 認証 |
|---|---|---|---|
| GET | `/api/v1/books` | 書籍一覧（検索・ジャンル絞り込み・ページネーション） | 不要 |
| GET | `/api/v1/books/{book}` | 書籍詳細（ジャンル・レビュー含む） | 不要 |
| POST | `/api/v1/books` | 書籍を登録 | Sanctum（Bearer トークン） |
| PUT | `/api/v1/books/{book}` | 書籍を更新（登録者本人のみ） | Sanctum（Bearer トークン） |
| DELETE | `/api/v1/books/{book}` | 書籍を削除（登録者本人のみ） | Sanctum（Bearer トークン） |

### 一覧のクエリパラメータ

| パラメータ | 内容 |
|---|---|
| `keyword` | タイトル・著者の部分一致（255 文字以内） |
| `genre_id` | ジャンル ID で絞り込み |
| `page` | ページ番号（1 以上） |
| `per_page` | 1 ページの件数（1〜100、既定 10） |

### レスポンスとステータスコード

| ケース | ステータス | ボディ |
|---|---|---|
| 一覧・詳細 | 200 | `{"data": ..., "links": ..., "meta": ...}`（詳細は `{"data": {...}}`） |
| 登録 | 201 | `{"data": {...}}` |
| 更新 | 200 | `{"data": {...}}` |
| 削除 | 204 | なし |
| バリデーションエラー | 422 | `{"message": "...", "errors": {"isbn": ["このISBNは既に登録されています。"]}}` |
| 存在しない ID | 404 | `{"message": "書籍が見つかりませんでした。"}` |
| 未認証（書き込み系） | 401 | `{"message": "認証が必要です。"}` |
| 他人の書籍（更新・削除） | 403 | `{"message": "この操作を実行する権限がありません。"}` |

JSON で受け取るため、リクエストには `Accept: application/json` を付けてください。

### トークンの発行と使い方

トークンの発行画面はありません。`tinker` で発行します。

```bash
# 1. トークンを発行（山田太郎の例。表示された文字列がトークンです）
sail artisan tinker --execute="echo App\Models\User::where('email', 'yamada@example.com')->first()->createToken('api')->plainTextToken;"
```

```bash
# 2. 取得したトークンを変数に入れる
TOKEN="1|xxxxxxxxxxxxxxxxxxxxxxxx"

# 一覧・詳細（認証不要）
curl -H "Accept: application/json" "http://localhost/api/v1/books?keyword=猫&per_page=5"
curl -H "Accept: application/json" http://localhost/api/v1/books/1

# 登録（ジャンル ID は /api/v1/books の genres で確認できます）
curl -X POST http://localhost/api/v1/books \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -d "title=APIから登録した本" -d "author=著者名" -d "isbn=9784000000001" \
  -d "published_date=2024-01-01" -d "genres[]=1"

# 更新（登録者本人のみ。上で登録した書籍 ID 12 の例）
curl -X PUT http://localhost/api/v1/books/12 \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -d "title=更新後のタイトル" -d "author=著者名" -d "isbn=9784000000001" \
  -d "published_date=2024-01-01" -d "genres[]=1"

# 削除（登録者本人のみ。成功すると 204）
curl -X DELETE http://localhost/api/v1/books/12 \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" -i

# 他人が登録した書籍を更新・削除しようとすると 403 になります
```

登録者は、リクエストの値ではなくトークンの持ち主になります。

## 画面一覧

| 画面 | パス | 認証 |
|---|---|---|
| 書籍一覧（検索・並び替え） | `/` または `/books` | 不要 |
| 書籍詳細 | `/books/{book}` | 不要 |
| 書籍登録（ISBN 検索） / 編集 | `/books/create`、`/books/{book}/edit` | 必要（編集は登録者のみ） |
| ランキング | `/ranking` | 不要 |
| お気に入り一覧 | `/favorites` | 必要 |
| ジャンル一覧・詳細・登録・編集 | `/genres` ほか | 必要 |
| レビュー編集 | `/reviews/{review}/edit` | 必要（投稿者のみ） |
| マイ読書レポート | `/reports` | 必要 |
| 読書計画 一覧・作成・編集 | `/reading-plans` ほか | 必要（本人のみ） |
| 通知一覧 | `/notifications` | 必要 |
| ログイン / 会員登録 | `/login`、`/register` | 不要 |

## ER 図

```mermaid
erDiagram
    users ||--o{ books : "登録する"
    users ||--o{ reviews : "投稿する"
    users ||--o{ favorites : "お気に入りにする"
    users ||--o{ review_likes : "いいねする"
    users ||--o{ reading_plans : "計画する"
    users ||--o{ notifications : "受け取る"
    users ||--o{ personal_access_tokens : "発行する"
    books ||--o{ reviews : "レビューされる"
    books ||--o{ book_genre : ""
    genres ||--o{ book_genre : ""
    books ||--o{ favorites : ""
    reviews ||--o{ review_likes : ""
    books ||--o{ reading_plans : ""

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
    }
    books {
        bigint id PK
        bigint user_id FK
        varchar title
        varchar author
        char isbn UK
        date published_date "nullable"
        text description "nullable"
        varchar image_url "nullable"
    }
    genres {
        bigint id PK
        varchar name UK
    }
    book_genre {
        bigint id PK
        bigint book_id FK
        bigint genre_id FK
    }
    reviews {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        tinyint rating
        text comment "nullable"
    }
    favorites {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
    }
    review_likes {
        bigint id PK
        bigint user_id FK
        bigint review_id FK
    }
    reading_plans {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        date target_date
        varchar status "in_progress / completed / expired"
        timestamp completed_at "nullable"
        timestamp expired_at "nullable"
    }
    notifications {
        char id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at "nullable"
    }
    personal_access_tokens {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        varchar name
        varchar token UK
    }
```

主な制約：
- `book_genre`：`(book_id, genre_id)` が UNIQUE。書籍削除で紐付けは削除、紐付くジャンルは削除不可（`restrictOnDelete`）
- `favorites`：`(user_id, book_id)` が UNIQUE、`review_likes`：`(user_id, review_id)` が UNIQUE
- 書籍を削除すると、レビュー・いいね・お気に入り・ジャンル紐付け・読書計画も一緒に削除（外部キーの cascade）
- `reading_plans`：`(status, target_date)` にインデックス

## 設計方針

- バリデーションは FormRequest、認可は Policy（`$this->authorize()`）に分離しています。
- 設定値は `.env` と `config/bookshelf.php`、画面に出すメッセージは `lang/ja/messages.php` に集約しています。
- 一覧は Eager Loading で N+1 を避け、開発・テスト時は `Model::preventLazyLoading()` で検知します。
- 複数のテーブルを更新する処理は `DB::transaction()` で囲んでいます。

## 作成者

yuki-btw
