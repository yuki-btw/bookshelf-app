# BookShelf 書籍レビューアプリ — 設計書 兼 実装指示書（CLAUDE.md）

COACHTECH 新模擬案件「Bookshelf」。要件シート（全13シート）と提供 Blade（basic / advanced）を読み込んで作成した**仮設計**。
面談でコーチ（PM役）の承認を得た項目は §12 の「ヒアリング記録」に結果を書き、差分があればこのファイルを直してから実装する。

- 提出：LMS テスト一覧から提出（GitHub リポジトリ URL＋要件シート）／提出予定日 2027-01-29
- 提供 Blade：`https://github.com/coachtech-prepared-file/Preparedblade-mockcase-BookShelf`（`basic` → 基本、`advanced` → 応用）。`resources/` を上書きコピー。**Blade は編集しない**（バックエンドを Blade に合わせる）
- 自分のリポジトリ：`yuki-btw/bookshelf-app`（Public、新規作成）
- ★ = 応用。基本（§1〜§10 の ★なし）を全部終えてから着手

---

## 0. 技術スタック・ルール（開発プロセスシートより・採点対象）

| 項目 | 内容 |
|---|---|
| 言語/FW | Laravel 10（`laravel/laravel:^10.0`、プロジェクト名 `bookshelf-app`）。シート3は「PHP: 8.5」、作成手順は laravelsail/php82-composer。Sail の PHP は `sail:install` が作る既定のまま使う |
| DB | シート3は「MySQL 8.4」（README の例は 8.0）。`sail:install --with=mysql` の既定イメージのまま使い、README には実際のバージョンを書く |
| 日本語化 | `config/app.php` の locale を `ja`、`lang/ja/` に手で配置。**laravel-lang/ 系パッケージは導入禁止**（要件シート明記） |
| 認証 | Laravel Fortify（Breeze/Jetstream 禁止） |
| ★API認証 | Laravel Sanctum（Bearer トークン） |
| フロント | Vite / Tailwind CSS ^3.4.0 / @tailwindcss/forms / Alpine.js |
| 開発ツール | Docker / Laravel Sail / phpMyAdmin |
| 外部API ★ | Google Books API（キーは `.env` の `GOOGLE_BOOKS_API_KEY`、`config/services.php` 経由） |

必須ルール
- 命名：PSR-12。テーブル snake_case 複数形、カラム snake_case 単数形、クラス PascalCase、変数/メソッド camelCase。ローマ字・無意味な名前禁止
- Controller は受付と返却だけ。重い処理は Model か `app/Services`
- **バリデーションは必ず FormRequest**。全 FormRequest に `messages()` で日本語文言
- **認可は必ず Policy**、Controller で `$this->authorize()`
- 設定値は `.env`。ハードコード禁止
- Git：**機能ごとにブランチ → main にマージ**。コミットは `feat: 書籍一覧表示を実装` 形式
- ★全 Controller / Model / FormRequest / Policy のメソッドに引数・戻り値の型。リレーションは `HasMany` 等の具体型
- ★主要メソッドに PHPDoc。★foreach より Collection メソッド
- ★複数 SQL の処理は `DB::transaction()`。★通知は Notification facade（database チャネル）。★限定値は PHP Enum + `casts`
- ★バッチは Console Command + Schedule
- カバレッジ：基本 60% 超、★応用込み 80% 以上（`sail artisan test --coverage`）。外部 API は `Http::fake()`
- Fortify の `add_two_factor_columns` マイグレーションは削除

---

## 1. 環境構築（環境構築手順シートどおり。違う手順だと採点不可）

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest \
  composer create-project laravel/laravel:^10.0 bookshelf-app
cd bookshelf-app
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest composer require laravel/sail --dev
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest php artisan sail:install --with=mysql
./vendor/bin/sail up -d
sail composer require laravel/fortify && sail artisan fortify:install
sail npm install && sail npm install alpinejs
sail npm install -D tailwindcss@^3.4.0 @tailwindcss/forms postcss autoprefixer && sail npx tailwindcss init -p
# tailwind.config.js は要件シートの内容で上書き（content に views / pagination、plugins: [forms]）
# 提供 Blade の resources/ を上書きコピー → sail npm run build
sail artisan migrate:fresh --seed
```
- `.env`：`DB_DATABASE=laravel`（要件シートどおり）。`APP_LOCALE` 相当として `config/app.php` の `locale` を `ja`、`timezone` を `Asia/Tokyo`
- phpMyAdmin を compose.yaml に追加（ポート 8080、変数名は `FORWARD_PHPMYADMIN_PORT`）
- `lang/ja/validation.php`・`lang/ja.json` を用意（FormRequest の messages() が主。Fortify 側の文言用）

---

## 2. テーブル設計（テーブル仕様書シートに転記する内容）

### ER 図（README にも貼る）
```mermaid
erDiagram
    users ||--o{ books : "登録する"
    users ||--o{ reviews : "投稿する"
    users ||--o{ favorites : ""
    users ||--o{ review_likes : ""
    users ||--o{ reading_plans : "★計画する"
    users ||--o{ notifications : "★受け取る"
    users ||--o{ personal_access_tokens : "★"
    books ||--o{ reviews : ""
    books ||--o{ book_genre : ""
    genres ||--o{ book_genre : ""
    books ||--o{ favorites : ""
    reviews ||--o{ review_likes : ""
    books ||--o{ reading_plans : "★"
```

| No | テーブル | カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|---|---|
| 1 | users | id | bigint unsigned | ○ | ○ | | `$table->id()` |
| | | name | varchar(255) | | ○ | | |
| | | email | varchar(255) | | ○ | | UNIQUE |
| | | email_verified_at | timestamp | | | | nullable |
| | | password | varchar(255) | | ○ | | ハッシュ化 |
| | | remember_token | varchar(100) | | | | nullable |
| | | created_at / updated_at | timestamp | | | | |
| 2 | books | id | bigint unsigned | ○ | ○ | | |
| | | user_id | bigint unsigned | | ○ | users(id) | 登録者。cascadeOnDelete |
| | | title | varchar(255) | | ○ | | |
| | | author | varchar(255) | | ○ | | |
| | | isbn | char(13) | | ○ | | UNIQUE（ISBN-13） |
| | | published_date | date | | ○（★nullable に変更） | | |
| | | description | text | | | | nullable |
| | | image_url | varchar(2048) | | | | nullable |
| | | created_at / updated_at | timestamp | | | | |
| 3 | genres | id | bigint unsigned | ○ | ○ | | |
| | | name | varchar(50) | | ○ | | UNIQUE |
| | | created_at / updated_at | timestamp | | | | |
| 4 | book_genre | id | bigint unsigned | ○ | ○ | | 中間テーブル |
| | | book_id | bigint unsigned | | ○ | books(id) | cascadeOnDelete |
| | | genre_id | bigint unsigned | | ○ | genres(id) | restrictOnDelete（紐付きジャンルは削除不可） |
| | | created_at / updated_at | timestamp | | | | UNIQUE(book_id, genre_id) |
| 5 | reviews | id | bigint unsigned | ○ | ○ | | |
| | | user_id | bigint unsigned | | ○ | users(id) | cascadeOnDelete |
| | | book_id | bigint unsigned | | ○ | books(id) | cascadeOnDelete |
| | | rating | tinyint unsigned | | ○ | | 1〜5 |
| | | comment | text | | | | nullable（Blade が `@if($review->comment)`） |
| | | created_at / updated_at | timestamp | | | | |
| 6 | favorites | id | bigint unsigned | ○ | ○ | | 中間テーブル |
| | | user_id | bigint unsigned | | ○ | users(id) | cascadeOnDelete |
| | | book_id | bigint unsigned | | ○ | books(id) | cascadeOnDelete |
| | | created_at / updated_at | timestamp | | | | UNIQUE(user_id, book_id) |
| 7 | review_likes | id | bigint unsigned | ○ | ○ | | 中間テーブル |
| | | user_id | bigint unsigned | | ○ | users(id) | cascadeOnDelete |
| | | review_id | bigint unsigned | | ○ | reviews(id) | cascadeOnDelete |
| | | created_at / updated_at | timestamp | | | | UNIQUE(user_id, review_id) |
| 8 | password_reset_tokens / failed_jobs | | | | | | Laravel 標準のまま |
| 9 | personal_access_tokens | | | | | | Laravel 標準（Sanctum 用。★で使用） |
| 10★ | reading_plans | id | bigint unsigned | ○ | ○ | | |
| | | user_id | bigint unsigned | | ○ | users(id) | cascadeOnDelete |
| | | book_id | bigint unsigned | | ○ | books(id) | cascadeOnDelete |
| | | target_date | date | | ○ | | 期日 |
| | | status | varchar(20) | | ○ | | `in_progress` / `completed` / `expired`（Enum cast）、default `in_progress`。INDEX(status, target_date) |
| | | completed_at | timestamp | | | | 読了日時。nullable |
| | | expired_at | timestamp | | | | 自動失効日時。nullable |
| | | created_at / updated_at | timestamp | | | | |
| 11★ | notifications | id | char(36) | ○ | ○ | | `sail artisan notifications:table` 標準（uuid / type / notifiable_type / notifiable_id / data(json) / read_at / timestamps） |

削除時の扱い：書籍削除 → reviews・review_likes・favorites・book_genre・reading_plans は FK cascade。★応用では Controller 側も `DB::transaction()` で `genres()->detach()` → `delete()` を明示。

---

## 3. モデルとリレーション

| モデル | リレーション |
|---|---|
| User | `books(): HasMany` / `reviews(): HasMany` / `favoriteBooks(): BelongsToMany(Book,'favorites')->withTimestamps()` / `likedReviews(): BelongsToMany(Review,'review_likes')->withTimestamps()` / ★`readingPlans(): HasMany`。`use Notifiable, HasApiTokens` |
| Book | `user(): BelongsTo` / `genres(): BelongsToMany(Genre)->withTimestamps()` / `reviews(): HasMany` / `favoritedByUsers(): BelongsToMany(User,'favorites')` / ★`readingPlans(): HasMany`。casts `published_date => date` |
| Genre | `books(): BelongsToMany(Book)` |
| Review | `user(): BelongsTo` / `book(): BelongsTo` / `likedByUsers(): BelongsToMany(User,'review_likes')` |
| ★ReadingPlan | `user()` / `book()`。casts `target_date => date, status => ReadingPlanStatus::class, completed_at, expired_at => datetime`。scope：`inProgress()` / `status(?string)` / `dueOn(Carbon)` |

Blade が使う名前に合わせること：`favoriteBooks` `likedReviews` `likedByUsers` `reviews_avg_rating` `reviews_count` `books_count`。

---

## 4. ルーティング（route 名は Blade と一致させる）

| メソッド | パス | route 名 | Controller@method | 認証 | 認可 |
|---|---|---|---|---|---|
| GET | / | books.index（`/` は同じ処理） | BookController@index | 公開 | |
| GET | /books | books.index | 〃 | 公開 | |
| GET | /books/create | books.create | @create | auth | |
| POST | /books | books.store | @store | auth | |
| ★GET | /books/isbn/{isbn} | books.isbn | BookIsbnController（invokable） | auth | `{isbn}` は `[0-9]{13}`、`/books/{book}` より先に定義 |
| GET | /books/{book} | books.show | @show | 公開 | |
| GET | /books/{book}/edit | books.edit | @edit | auth | BookPolicy@update |
| PUT | /books/{book} | books.update | @update | auth | BookPolicy@update |
| DELETE | /books/{book} | books.destroy | @destroy | auth | BookPolicy@delete |
| POST | /books/{book}/reviews | reviews.store | ReviewController@store | auth | |
| GET | /reviews/{review}/edit | reviews.edit | @edit | auth | ReviewPolicy@update |
| PUT | /reviews/{review} | reviews.update | @update | auth | ReviewPolicy@update |
| DELETE | /reviews/{review} | reviews.destroy | @destroy | auth | ReviewPolicy@delete |
| POST | /reviews/{review}/like | reviews.like | ReviewLikeController（invokable） | auth | |
| POST | /books/{book}/favorites | favorites.toggle | FavoriteController@toggle | auth | |
| GET | /favorites | favorites.index | FavoriteController@index | auth | |
| GET/POST/PUT/DELETE | /genres… | genres.index/create/store/show/edit/update/destroy | GenreController（resource） | auth | なし（ログインユーザー全員がマスタ管理可） |
| GET | /ranking | ranking.index | RankingController（invokable） | 公開 | |
| ★GET | /reports | reports.index | ReportController（invokable） | auth | |
| ★resource（show 除く） | /reading-plans… | reading-plans.index/create/store/edit/update/destroy | ReadingPlanController | auth | ReadingPlanPolicy |
| ★POST | /reading-plans/{plan}/complete | reading-plans.complete | ReadingPlanController@complete | auth | ReadingPlanPolicy@complete |
| ★GET | /notifications | notifications.index | NotificationController@index | auth | |
| ★POST | /notifications/{id}/read | notifications.read | NotificationController@read | auth | 自分の通知のみ（`$request->user()->notifications()->findOrFail($id)`） |
| POST | /logout | logout | Fortify | auth | |

ルートモデルバインディングのパラメータ名：`{plan}` は `ReadingPlan` に `Route::bind`/`->parameters(['reading-plans' => 'plan'])` で対応。編集 Blade の変数は `$readingPlan`。

### 公開 API（routes/api.php、prefix `v1`、name `api.v1.`）
| メソッド | URI | 基本 | ★応用 |
|---|---|---|---|
| GET | /api/v1/books | 認証なし | 認証なし |
| GET | /api/v1/books/{book} | 認証なし | 認証なし |
| POST | /api/v1/books | 認証なし | `auth:sanctum` |
| PUT | /api/v1/books/{book} | 認証なし | `auth:sanctum` + BookPolicy@update |
| DELETE | /api/v1/books/{book} | 認証なし | `auth:sanctum` + BookPolicy@delete |

---

## 5. 画面遷移・フラッシュメッセージ

フラッシュは `session('success')` / `session('error')`。`error` を表示できる Blade は books/index と genres/index だけなので、エラー系はそこへ戻す。

| 操作 | 成功時 | 失敗時 |
|---|---|---|
| 会員登録 | 自動ログイン → `/`（書籍一覧） | 入力保持で /register |
| ログイン | `/`（intended 優先） | 入力保持で /login、「ログイン情報が登録されていません。」 |
| ログイン済みで /login・/register | `/` へリダイレクト（Fortify home = `/`） | |
| ログアウト | /login | |
| 未ログインで auth ページ | /login | |
| 書籍登録 | books.show／「書籍を登録しました。」 | 入力保持で create |
| 書籍更新 | books.show／「書籍を更新しました。」 | 入力保持で edit |
| 書籍削除 | books.index／「書籍を削除しました。」 | |
| 他人の書籍の編集・更新・削除 | 403 | |
| レビュー投稿 | books.show／「レビューを投稿しました。」 | 入力保持で books.show |
| レビュー更新 | books.show／「レビューを更新しました。」 | 入力保持で edit |
| レビュー削除 | books.show／「レビューを削除しました。」（いいねも cascade） | |
| 他人のレビューの編集・削除 | 403 | |
| お気に入りトグル | back()／「お気に入りに追加しました。」「お気に入りを解除しました。」 | |
| いいねトグル | back()／「いいねしました。」「いいねを取り消しました。」（自分のレビューにも可） | |
| ジャンル登録 | genres.index／「ジャンルを登録しました。」 | 入力保持で create |
| ジャンル更新 | genres.index／「ジャンルを更新しました。」 | 入力保持で edit |
| ジャンル削除 | genres.index／「ジャンルを削除しました。」 | 書籍が紐付いていたら genres.index／error「このジャンルには書籍が登録されているため削除できません。」 |
| 存在しない ID | 404 | |
| ★読書計画 登録 | reading-plans.index／「読書計画を登録しました。」 | 入力保持で create |
| ★読書計画 更新 | reading-plans.index／「読書計画を更新しました。」 | 入力保持で edit |
| ★読書計画 削除 | reading-plans.index／「読書計画を削除しました。」 | |
| ★読了する | reading-plans.index／「読了にしました。」 | |
| ★他人の計画 | 403（Seeder の ID 6 で確認） | |
| ★通知 既読 | back()／「通知を既読にしました。」 | |

---

## 6. 画面ごとの仕様（Blade 変数の約束）

| 画面 | Controller が渡す変数 | 仕様 |
|---|---|---|
| books/index | `$books`（paginate 10, `with('genres')`, `withAvg('reviews','rating')`）, ★`$genres` | 基本：`latest()`。★`keyword`（title / author 部分一致）・`genre`（genre_id）・`sort`（要件シートは latest、Blade の option 値は newest → 両方を「新しい順」として受け付ける。既定 / oldest / title 昇順 / rating 降順・レビュー無しは最後 `orderByRaw('reviews_avg_rating IS NULL')`）。`->withQueryString()` で条件維持 |
| books/show | `$book`（`load(['genres','reviews.user','reviews.likedByUsers'])`） | ログインユーザーは `favoriteBooks`/`likedReviews` を eager load して N+1 回避 |
| books/create・edit | `$genres`（全件 name 順）, edit は `$book`, `$bookGenreIds` | |
| reviews/edit | `$review`（`load('book')`） | |
| favorites/index | `$books`（`$user->favoriteBooks()->latest('favorites.created_at')->paginate(10)`） | |
| genres/index | `$genres`（`withCount('books')`） | |
| genres/show | `$genre`, `$books`（`$genre->books()->with('genres')->paginate(10)`） | |
| ranking/index | `$rankedBooks` | `has('reviews')->withAvg('reviews','rating')->withCount('reviews')->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->take(10)`（同点はレビュー数→ID） |
| ★reports/index | `$stats` | 下記 §9 |
| ★reading-plans/index | `$readingPlans`（`with('book')`、target_date 昇順）, `$currentStatus` | `?status=` で絞り込み（Enum 値以外は無視して全件） |
| ★reading-plans/create | `$books`（全書籍 title 順） | |
| ★reading-plans/edit | `$readingPlan` | |
| ★notifications/index | `$notifications`（`$user->notifications()->paginate(20)`） | `data` は `title` / `body` / `timing` / `reading_plan_id` / `book_id` |
| navigation | `$unreadNotificationCount` は Blade 内で計算済み | |

---

## 7. バリデーション（FormRequest と日本語メッセージ）

| FormRequest | 項目 | ルール | 主なメッセージ |
|---|---|---|---|
| StoreBookRequest | title | required, string, max:255 | 「タイトルを入力してください。」「タイトルは255文字以内で入力してください。」 |
| | author | required, string, max:255 | 「著者名を入力してください。」 |
| | isbn | required, digits:13, unique:books,isbn | 「ISBNを入力してください。」「ISBNは13桁の数字で入力してください。」「このISBNは既に登録されています。」 |
| | published_date | required, date, before_or_equal:today（★nullable） | 「出版日を入力してください。」「出版日は正しい日付で入力してください。」「出版日は今日以前の日付を入力してください。」 |
| | description | nullable, string, max:2000 | 「説明は2000文字以内で入力してください。」 |
| | image_url | nullable, url, max:2048 | 「画像URLは正しいURL形式で入力してください。」 |
| | genres / genres.* | required, array, min:1 / integer, exists:genres,id | 「ジャンルを1つ以上選択してください。」「選択されたジャンルが存在しません。」 |
| UpdateBookRequest | 同上 | isbn は `Rule::unique('books')->ignore($this->book)` | 同上 |
| StoreReviewRequest / UpdateReviewRequest | rating | required, integer, between:1,5 | 「評価を選択してください。」「評価は1〜5の範囲で選択してください。」 |
| | comment | nullable, string, max:1000 | 「コメントは1000文字以内で入力してください。」 |
| StoreGenreRequest | name | required, string, max:50, unique:genres,name | 「ジャンル名を入力してください。」「ジャンル名は50文字以内で入力してください。」「このジャンル名は既に登録されています。」 |
| UpdateGenreRequest | name | 同上＋ignore 自身 | 同上 |
| 会員登録（Fortify CreateNewUser → RegisterRequest のルールを流用） | name | required, string, max:255 | 「お名前を入力してください。」 |
| | email | required, email, max:255, unique:users | 「メールアドレスを入力してください。」「メールアドレスはメール形式で入力してください。」「このメールアドレスは既に登録されています。」 |
| | password | required, string, min:8, confirmed | 「パスワードを入力してください。」「パスワードは8文字以上で入力してください。」「パスワードと一致しません。」 |
| ログイン（LoginRequest を Fortify にバインド） | email / password | required, email / required | 「メールアドレスを入力してください。」「パスワードを入力してください。」 |
| Api\IndexBookRequest | keyword / genre_id / page / per_page | nullable string max:255 / nullable integer exists:genres,id / nullable integer min:1 / nullable integer between:1,100（既定 10） | 日本語 |
| Api\StoreBookRequest | Web 版と同じ＋user_id | user_id：required, integer, exists:users,id（★削除し `$request->user()->id` を使う） | 「登録者IDを指定してください。」「指定された登録者は存在しません。」 |
| Api\UpdateBookRequest | 同上＋isbn ignore | | |
| ★StoreReadingPlanRequest | book_id | required, integer, exists:books,id、同じ書籍で読書中（in_progress）の計画がある場合は不可 | 「書籍を選択してください。」「この書籍は既に読書中の計画があります。」 |
| | target_date | required, date, after_or_equal:today | 「期日を入力してください。」「期日は今日以降の日付を入力してください。」 |
| ★UpdateReadingPlanRequest | target_date | required, date, after_or_equal:today | 同上 |

API の FormRequest は `failedValidation` を上書きせず、`Accept: application/json` で Laravel 標準の 422 `{"message","errors"}` を返す。

★応用で nullable にする項目：`published_date`（データ要件シートに明記）。Google Books で出版日が取れない本があるため。

---

## 8. 公開 API の仕様

- Controller：`App\Http\Controllers\Api\V1\BookController`（apiResource）
- Resource：`BookResource`（一覧）／詳細は `BookResource` に reviews を `whenLoaded` で含める。`ReviewResource`、`GenreResource`
- 一覧：`?keyword=&genre_id=&per_page=&page=`、`with('genres')->withAvg('reviews','rating')->withCount('reviews')`、ページネーション meta 付き

```json
// GET /api/v1/books  200
{ "data": [ { "id": 1, "title": "吾輩は猫である", "author": "夏目漱石", "isbn": "9784101010014",
  "published_date": "1905-01-01", "description": "…", "image_url": "https://placehold.co/…",
  "genres": [ { "id": 1, "name": "小説" } ], "average_rating": 4.3, "reviews_count": 3,
  "user": { "id": 1, "name": "山田太郎" }, "created_at": "2026-12-17T10:00:00+09:00" } ],
  "links": { … }, "meta": { "current_page": 1, "per_page": 10, "total": 11, … } }
// GET /api/v1/books/{id}  200 → 上記＋ "reviews": [ { "id", "user_name", "rating", "comment", "created_at" } ]
```

| ケース | ステータス | ボディ |
|---|---|---|
| 一覧・詳細成功 | 200 | 上記 |
| 登録成功 | 201 | `{"data": {…}}` |
| 更新成功 | 200 | `{"data": {…}}` |
| 削除成功 | 204 | なし |
| バリデーションエラー | 422 | `{"message": "…", "errors": {"isbn": ["このISBNは既に登録されています。"]}}` |
| 存在しない ID | 404 | `{"message": "書籍が見つかりませんでした。"}` |
| ★未認証 | 401 | `{"message": "認証が必要です。"}` |
| ★他人の書籍 | 403 | `{"message": "この操作を実行する権限がありません。"}` |

例外の JSON 化：`app/Exceptions/Handler.php` の `register()` で `api/*` に対し `ModelNotFoundException`/`NotFoundHttpException` → 404、★`AuthenticationException` → 401、★`AuthorizationException`/`AccessDeniedHttpException` → 403 を上記形式で返す。
★トークン発行：画面は作らない。README に `sail artisan tinker` で `User::first()->createToken('api')->plainTextToken` を出す手順と curl 例を書く。

---

## 9. ★ 応用：検索・ISBN・レポート

### ISBN 検索（GET /books/isbn/{isbn}）
- `App\Services\GoogleBooksService::findByIsbn(string $isbn): ?array`。`Http::timeout(5)->get('https://www.googleapis.com/books/v1/volumes', ['q' => "isbn:{$isbn}", 'key' => config('services.google_books.key')])`
- 返却 JSON（Blade の JS に合わせる）：`{"title","author","description","image_url","published_date"}`。author は `authors` を「、」連結、image_url は `imageLinks.thumbnail` を https 化
- エラー（JS は `data.error` を表示）：13桁以外 → 422 `{"error":"ISBNは13桁の数字で入力してください。"}`／該当なし → 404 `{"error":"該当する書籍が見つかりませんでした。"}`／API 失敗・タイムアウト → 503 `{"error":"書籍情報の取得に失敗しました。時間をおいて再度お試しください。"}`

### マイ読書レポート（GET /reports）— `App\Services\ReadingReportService::build(User): array`、Collection メソッドで集計
```php
$stats = [
  'summary' => ['total_reviews' => int, 'books_read' => int /* レビューしたユニーク書籍数 */, 'average_rating' => float /* 0件なら0 */],
  'rating_distribution' => collect([5 => n, 4 => n, 3 => n, 2 => n, 1 => n]), // Blade が ->max() を呼ぶので Collection
  'top_rated_books' => [ ['id','title','author','image_url','rating'] ], // 自分の rating>=4、rating 降順→新しい順、最大5件（同じ本は最高評価1件）
  'genre_ratings' => [ ['id','name','average_rating','count'] ],          // 自分のレビューをジャンル別に平均、平均降順→件数降順、最大5件
];
```
レビュー0件でもエラーにならない（全部0・空配列）。

---

## 10. ★ 応用：読書計画＋リマインダー

### Enum `App\Enums\ReadingPlanStatus`（string backed）
| case | value | label() | badgeClass() |
|---|---|---|---|
| InProgress | in_progress | 読書中 | `bg-blue-100 text-blue-800` |
| Completed | completed | 読了 | `bg-green-100 text-green-800` |
| Expired | expired | 期限切れ | `bg-gray-100 text-gray-800` |

### ルール
- 作成：書籍＋期日（今日以降）。同じユーザーが同じ書籍で `in_progress` の計画を2つ持てない
- 編集：期日だけ変更可。**読書中の計画のみ編集可**（読了・期限切れは Policy で 403）
- 読了する：読書中・期限切れ → `completed`、`completed_at = now()`。読了済みには不可（403）
- 削除：所有者ならどの状態でも可
- Policy：view/update/delete/complete とも `$plan->user_id === $user->id`（update は加えて in_progress）

### 日次バッチ `reading-plans:process`（`app/Console/Commands/ProcessReadingPlans.php`、`Kernel::schedule` で `dailyAt('09:00')`）
1. **自動失効**：`in_progress` かつ `target_date < today` → `expired`、`expired_at = now()`（`DB::transaction`）
2. **リマインダー**（`ReadingPlanReminder` 通知、database チャネル）
   | timing | 対象 | title | body |
   |---|---|---|---|
   | three_days_before | in_progress かつ target_date = today+3 | 期日まであと3日です | 「{書籍名}」の読書期日は{m月d日}です。 |
   | on_due_date | in_progress かつ target_date = today | 今日が期日です | 「{書籍名}」の読書期日は今日です。 |
   | three_days_after | expired かつ target_date = today−3 | 期日から3日経ちました | 「{書籍名}」の期日が過ぎています。新しい計画を立てて読書を再開しましょう。 |
3. 二重送信防止：同じ plan_id＋timing の通知が既にあれば送らない
4. 出力：`失効: n件 / 通知: n件`

### Seeder（要件シートどおり、`Carbon::today()` 基準）
山田太郎：①+3日 in_progress ②今日 in_progress ③−3日 in_progress（バッチで失効＋3日後通知）④+7日 in_progress ⑤−10日 completed（completed_at −5日）／鈴木花子：⑥+5日 in_progress（403 確認用）。book_id はすべて別の書籍。

---

## 11. Seeder（基本）・テスト

Seeder は要件シート（シート9）の値をそのまま使う。ユーザー＝山田太郎・鈴木花子・田中一郎・佐藤美咲・高橋健太（yamada/suzuki/tanaka/sato/takahashi@example.com）、ジャンル＝小説・ビジネス・技術書・自己啓発・エッセイ・歴史・科学・芸術・料理・旅行、書籍11冊は登録者を `User::first()`、BookSeeder は firstOrCreate＋`genres()->sync()`、ReviewSeeder は `create`（各書籍2〜4件・計32件）。（UserSeeder 5人・password は Hash::make／GenreSeeder 10件／BookSeeder 11冊・image_url `https://placehold.co/200x300/e2e8f0/475569?text={番号}`／ReviewSeeder 32件 rating 3〜5／FavoriteSeeder 各3〜5冊／ReviewLikeSeeder 各レビュー0〜3人・自分以外。firstOrCreate・sync・syncWithoutDetaching の指定を守る）。★BookSeeder は登録者ランダム、★ReviewSeeder は rating 1〜5・評価別コメント・件数 rand(2,4)。

テスト（`tests/Unit`・`tests/Feature`、`RefreshDatabase`、Factory 使用）
| カテゴリ | 主なケース |
|---|---|
| モデル（Unit） | 各リレーションの型と取得、casts |
| 画面アクセス | 公開ページ 200、auth ページは未ログインで /login、ログイン済みで /login → / |
| 書籍CRUD | 登録・更新・削除と DB、ジャンル紐付け、各バリデーション、ISBN 重複／自分は除外、他人は 403 |
| レビュー | 投稿・更新・削除、rating 範囲、他人は 403、削除でいいねも消える |
| ジャンル | CRUD、名前重複、紐付きありは削除拒否＋error |
| お気に入り | トグル追加・解除、一覧に出る、未ログインは /login |
| いいね | トグル、件数 |
| ランキング | 平均降順、レビュー無しは出ない、最大10件 |
| 認証 | 登録・ログイン・ログアウト、各バリデーション文言 |
| 公開API | 一覧（検索・絞り込み・ページネーション・構造）、詳細、404、登録 201、422、更新、削除 204 |
| ★検索・フィルタ／ソート | keyword・genre・4種のソート・条件維持 |
| ★書籍CRUD 認可詳細 | 他人の edit/update/destroy、ゲスト |
| ★ISBN | `Http::fake` で成功・該当なし・API エラー・桁数不正 |
| ★レポート | 4種の集計値、0件ユーザー |
| ★Sanctum | 未認証 401、他人 403、本人 201/200/204 |
| ★読書計画／期限変更 | CRUD・重複不可・過去日不可・他人 403・読了・読了後は編集不可 |
| ★リマインダー／自動失効バッチ | `Carbon::setTestNow` で3タイミングの通知と二重送信防止、失効 |

---

## 11.5 想定される要望への先回り（仮制作の方針）

面談前に**この設計のまま仮制作する**。コーチから変更を言われそうな箇所は、最初から1か所直せば切り替わる作りにしておく。

### A. 設定値は `config/bookshelf.php` に集約（変更要望は値を変えるだけ）
```php
return [
    'per_page' => 10,                       // 一覧のページ件数（書籍・ジャンル詳細・お気に入り）
    'api' => ['per_page' => 10, 'max_per_page' => 100],
    'ranking' => ['limit' => 10, 'min_reviews' => 1],     // 「レビュー3件以上のみ」等の要望に対応
    'reviews' => [
        'one_per_book' => false,            // 「1人1冊1レビューにして」→ true（StoreReviewRequest で検証）
        'comment_required' => false,        // 「コメント必須にして」→ true
        'comment_max' => 1000,
    ],
    'likes' => ['allow_own_review' => true], // 「自分のレビューにいいね不可」→ false（不可時は back() + error）
    'books' => [
        'allow_future_published_date' => false, // 「発売予定の本も登録したい」→ true
        'description_max' => 2000,
    ],
    'reading_plans' => [
        'editable_statuses' => ['in_progress'],  // 「期限切れも期日延長したい」→ ['in_progress','expired']（延長すると in_progress に戻す）
        'reminder_days_before' => 3,
        'reengage_days_after' => 3,
        'batch_time' => '09:00',
    ],
];
```

### B. 文言は `lang/ja/messages.php` に集約
フラッシュメッセージは Controller に直書きせず `__('messages.book.created')` で呼ぶ。「文言を変えて」と言われたらこのファイルだけ直す。FormRequest の `messages()` は採点要件なので各クラスに書く（ただし共通の言い回しで統一）。

### C. 入力のゆれを先に吸収（指摘されやすい点）
- ISBN：`prepareForValidation()` でハイフン・空白を除去し、全角数字を半角に変換（`mb_convert_kana($v, 'n')`）してから `digits:13`
- 前後の空白：Laravel 標準の TrimStrings に任せる
- ジャンル ID：チェックボックス改ざん対策で `exists:genres,id`
- ページ番号：不正な `page` は 1 扱い（Laravel 標準）

### D. 先に入れておく品質対策（コーチが見るポイント）
- **N+1 対策**：全一覧で eager load。`Model::preventLazyLoading(! app()->isProduction())` を `AppServiceProvider` に入れて、開発中に気付けるようにする
- **二重送信**：お気に入り・いいねは `toggle()`（中間テーブル UNIQUE があるので重複しない）
- **削除の安全性**：書籍削除は FK cascade ＋ 基本段階から `DB::transaction()` で包む
- **ジャンル削除拒否**：`$genre->books()->exists()` で確認し error を返す（DB 側も restrictOnDelete で二重に守る）
- **ISBN 検索**：`throttle:30,1`、結果を `Cache::remember("isbn:{$isbn}", now()->addDay(), …)` でキャッシュ
- **認可**：Blade の `@can` に合わせて Policy を `AuthServiceProvider` に登録（Laravel 10 は自動検出も可だが明示）
- **404/403 画面**：Laravel 標準のエラーページを日本語化した `resources/views/errors/403.blade.php`・`404.blade.php` を追加（提供 Blade の編集ではなく追加なので可）
- **ログイン失敗文言**：Fortify 標準の英語を「ログイン情報が登録されていません。」に置き換え

### E. 面談でこう言われたら（想定 Q&A）
| 想定される要望・質問 | 対応 |
|---|---|
| 1人が同じ本に何度もレビューできるのはおかしい | `reviews.one_per_book = true`。投稿時「この書籍には既にレビューを投稿済みです。」。DB に UNIQUE は付けない（Seeder の都合と切替のため） |
| 自分のレビューにいいねできるのは不自然 | `likes.allow_own_review = false` |
| コメント必須にしたい | `reviews.comment_required = true` |
| 発売前の本も登録したい | `books.allow_future_published_date = true` |
| ランキングはレビュー1件だけの本が上位に来るのが不公平 | `ranking.min_reviews = 3`（`has('reviews', '>=', n)`） |
| ジャンルは誰でも編集できてよいのか | 現状はログインユーザー全員。管理者を作るなら users に `is_admin` を追加し GenrePolicy を作る（要件外なので提案のみ） |
| 紐付きジャンルは削除時に紐付けだけ外せばよいのでは | 要件で「削除を制限」と明記されているため拒否のまま、と回答 |
| 削除した書籍のレビューはどうなるか | cascade で一緒に削除。論理削除（SoftDeletes）は要件外なので採用しない |
| 期限切れの計画も期日を延長したい | `reading_plans.editable_statuses` に expired を追加。更新時に in_progress に戻し expired_at を null |
| リマインダーの時刻・タイミングを変えたい | `reading_plans.*` の値を変更 |
| API の件数上限は | `per_page` 最大100、既定10 |
| API の登録者はどう決めるか | 基本は `user_id` を受け取る（要件どおり）。★応用で廃止しトークンのユーザーにする |

---

## 12. ヒアリング記録（「あなたのタスク」シートの記入欄に転記）

面談では「〜と設計しましたが問題ないですか？」の形で聞く。結果を右列に書く。

| # | 設計タスク | 提案（このファイルの設計） | PM回答 |
|---|---|---|---|
| 1 | 画面遷移 | 登録成功は詳細画面、削除は一覧へ。バリデーションエラーは入力を保持して元のフォームへ。会員登録後は自動ログインして書籍一覧へ（§5） | |
| 2 | フラッシュメッセージ | 「書籍を登録しました。」等、§5 の文言で統一 | |
| 3 | 認可 | 書籍・レビュー・読書計画は Policy で本人のみ、違反は 403。ジャンルはログインユーザー全員が管理可。紐付き書籍があるジャンルはエラーを出して削除拒否 | |
| 4 | バリデーション | §7。ISBN は数字13桁＋一意（編集時は自身除外）、出版日は今日以前、ジャンル1つ以上、コメント任意で1000字まで | |
| 5 | エラーメッセージ | 「タイトルを入力してください。」形式の日本語で全 FormRequest に定義 | |
| 6 | テストケース | §11。認可は 403、未ログインは /login へのリダイレクトを検証 | |
| 7 | テーブル設計 | §2。中間テーブルは id＋複合 UNIQUE。レビューは同じ本に複数投稿可（制限なし）でよいか | |
| 8 | 公開API | §8。一覧に タイトル・著者・ISBN・ジャンル・平均評価・レビュー件数、成功 201/204、エラー 404/422 | |
| 9 | ★Sanctum | Bearer トークン。未認証 401、他人 403。登録者は user_id パラメータをやめてトークンのユーザーにする | |
| 10 | ★検索・ソート | keyword は title/author 部分一致、rating 順でレビュー無しは最後、条件はページ送りで維持 | |
| 11 | ★ISBN 検索 | 失敗時は 404/422/503 と `{"error": "…"}` | |
| 12 | ★レポート | 平均評価は自分のレビューの平均、高評価 TOP5 は4以上、ジャンル別 TOP5 は平均→件数順 | |
| 13 | ★読書計画 | 状態3種（読書中/読了/期限切れ）。同じ本で読書中の計画は1つまで、期日は今日以降、編集は読書中のみ、期限切れからも読了可 | |
| 14 | ★リマインダー | 毎日9時。3日前・当日・期限3日後の3回、同じ通知は1回だけ。期限切れは期日翌日に自動で切り替え | |
| 15 | その他 | いいねは自分のレビューにも可でよいか／ランキング同点はレビュー数の多い順でよいか | |

---

## 13. ブランチと実装順（カンバンのマイルストーンに対応）

| # | ブランチ | 内容 |
|---|---|---|
| 2 | feature/setup | Sail・Fortify・Tailwind・Blade(basic)・日本語化・例外ページ |
| 3 | feature/database | マイグレーション・モデル・Factory・Seeder |
| 4 | feature/books | 書籍 CRUD＋BookPolicy |
| 5 | feature/reviews | レビュー＋ReviewPolicy |
| 6 | feature/favorites-likes | お気に入り・いいね |
| 7 | feature/ranking | ランキング |
| 8 | feature/genres | ジャンル |
| 9 | feature/api | 公開 API |
| 10 | feature/tests-basic | 基本テスト（60%超） |
| 11 | feature/advanced-setup | Blade(advanced)・Sanctum・新テーブル・型宣言/PHPDoc/Collection |
| 12 | feature/api-sanctum | API 認証・認可 |
| 13 | feature/search-isbn | 検索・ソート・ISBN |
| 14 | feature/report | マイ読書レポート |
| 15 | feature/reading-plans | 読書計画・通知・バッチ |
| 16 | feature/tests-advanced | 応用テスト（80%以上） |
| 17 | — | Pint・README（プロジェクト名/概要/ER図/環境構築/使用技術/作成者/API一覧/開発環境URL）・通し確認 |

各段階の完了条件：`sail artisan migrate:fresh --seed` が通る／`sail artisan test` 全通過／`sail bin pint --test` 通過 → main にマージして push。

## 14. 仮制作の進め方（面談前）
1. 面談前にマイルストーン 2〜10（基本機能＋テスト）をこの設計のまま作り切る。§11.5 の config と文言ファイルも最初から入れる
2. 面談では §12 の表と、実際に動く画面を見せて承認をもらう
3. 指摘があれば §11.5 の config／文言ファイルの変更で済ませ、テストを直す
4. 承認後に ★応用（11〜16）へ進む。advanced の Blade を上書きする前に、basic で追加したファイル（errors/*.blade.php 等）を消さないよう注意
