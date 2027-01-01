<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍一覧_ap_iで書籍を取得できる(): void
    {
        $user = User::factory()->create();

        Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->getJson('/api/v1/books');

        $response->assertStatus(200);

        $response->assertJsonStructure([
            'data',
            'meta',
        ]);

        $response->assertJsonPath('data.0.title', 'テスト書籍');
    }

    public function test_書籍一覧_ap_iでキーワード検索ができる(): void
    {
        $user = User::factory()->create();

        Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '別の著者',
            'isbn' => '1234567890124',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->getJson('/api/v1/books?keyword=Laravel');

        $response->assertStatus(200);

        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath('data.0.title', 'Laravel入門');
    }

    public function test_書籍一覧_ap_iでジャンルによる絞り込みができる(): void
    {
        $user = User::factory()->create();

        $genre1 = Genre::create([
            'name' => '小説',
        ]);

        $genre2 = Genre::create([
            'name' => '技術書',
        ]);

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト小説',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト技術書',
            'author' => '別の著者',
            'isbn' => '1234567890124',
            'published_date' => '2026-01-01',
        ]);

        $book1->genres()->attach($genre1->id);
        $book2->genres()->attach($genre2->id);

        $response = $this->getJson('/api/v1/books?genre_id='.$genre1->id);

        $response->assertStatus(200);

        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath('data.0.title', 'テスト小説');
    }

    public function test_書籍一覧_ap_iでページネーションができる(): void
    {
        $user = User::factory()->create();

        Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍1',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍2',
            'author' => 'テスト著者',
            'isbn' => '1234567890124',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->getJson('/api/v1/books?per_page=1&page=1');

        $response->assertStatus(200);

        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.per_page', 1);
    }

    public function test_書籍詳細_ap_iで書籍を取得できる(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->getJson('/api/v1/books/'.$book->id);

        $response->assertStatus(200);

        $response->assertJsonPath('data.title', 'テスト書籍');
        $response->assertJsonPath('data.author', 'テスト著者');

        $response->assertJsonStructure([
            'data' => [
                'id',
                'title',
                'author',
                'isbn',
                'genres',
                'reviews',
            ],
        ]);
    }

    public function test_書籍詳細_ap_iでジャンルとレビューを取得できる(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->create([
            'name' => 'レビュー投稿者',
        ]);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $book->genres()->attach($genre->id);

        Review::create([
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても面白かったです。',
        ]);

        $response = $this->getJson('/api/v1/books/'.$book->id);

        $response->assertStatus(200);

        $response->assertJsonPath('data.genres.0.name', '小説');
        $response->assertJsonPath('data.reviews.0.user_name', 'レビュー投稿者');
        $response->assertJsonPath('data.reviews.0.rating', 5);
        $response->assertJsonPath('data.reviews.0.comment', 'とても面白かったです。');

        $response->assertJsonStructure([
            'data' => [
                'reviews' => [
                    '*' => [
                        'created_at',
                    ],
                ],
            ],
        ]);
    }

    public function test_存在しない書籍_i_dを指定すると404エラーになる(): void
    {
        $response = $this->getJson('/api/v1/books/99999');

        $response->assertStatus(404);

        $response->assertJson([
            'error' => '書籍が見つかりませんでした。',
        ]);
    }

    public function test_書籍登録_ap_iで書籍を登録できる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '小説',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', [
            'title' => '新規登録書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'description' => 'テスト用の書籍です。',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(201);

        $response->assertJsonPath('data.title', '新規登録書籍');

        $this->assertDatabaseHas('books', [
            'title' => '新規登録書籍',
            'isbn' => '1234567890123',
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $response->json('data.id'),
            'genre_id' => $genre->id,
        ]);
    }

    public function test_書籍登録_ap_iでタイトルが未入力の場合はバリデーションエラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => '',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'title',
        ]);

        $response->assertJsonPath(
            'errors.title.0',
            'タイトルは必須です。'
        );
    }

    public function test_書籍登録_ap_iで_isb_nが不正な場合はバリデーションエラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '12345',
            'published_date' => '2026-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'isbn',
        ]);

        $response->assertJsonPath(
            'errors.isbn.0',
            'ISBNは13桁で入力してください。'
        );
    }

    public function test_書籍登録_ap_iでジャンルが未選択の場合はバリデーションエラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'genres' => [],
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'genres',
        ]);

        $response->assertJsonPath(
            'errors.genres.0',
            'ジャンルは1つ以上選択してください。'
        );
    }

    public function test_書籍登録_ap_iで存在しないジャンル_i_dを指定するとバリデーションエラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'genres' => [99999],
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'genres.0',
        ]);

        $response->assertJsonFragment([
            'genres.0' => [
                '選択されたジャンルは存在しません。',
            ],
        ]);
    }

    public function test_書籍登録_ap_iで重複した_isb_nを指定するとバリデーションエラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        Book::create([
            'user_id' => $user->id,
            'title' => '既存書籍',
            'author' => '既存著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->postJson('/api/v1/books', [
            'user_id' => $user->id,
            'title' => '新規書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'isbn',
        ]);

        $response->assertJsonPath(
            'errors.isbn.0',
            'そのISBNは既に使用されています。'
        );
    }

    public function test_未認証で書籍登録_apiを実行すると401エラーになる(): void
    {
        $response = $this->postJson('/api/v1/books', []);

        $response->assertStatus(401);
    }

    public function test_書籍更新_ap_iで書籍を更新できる(): void
    {
        $user = User::factory()->create();

        $genre1 = Genre::create([
            'name' => '小説',
        ]);

        $genre2 = Genre::create([
            'name' => '技術書',
        ]);

        $book = Book::create([
            'user_id' => $user->id,
            'title' => '更新前の書籍',
            'author' => '更新前の著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $book->genres()->attach($genre1->id);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/books/'.$book->id, [
            'title' => '更新後の書籍',
            'author' => '更新後の著者',
            'isbn' => '1234567890124',
            'published_date' => '2026-02-01',
            'description' => '更新後の説明です。',
            'genres' => [$genre2->id],
        ]);

        $response->assertStatus(200);

        $response->assertJsonPath('data.title', '更新後の書籍');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後の書籍',
            'author' => '更新後の著者',
            'isbn' => '1234567890124',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre2->id,
        ]);

        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre1->id,
        ]);
    }

    public function test_存在しない書籍_i_dを指定して更新すると404エラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->putJson('/api/v1/books/99999', [
            'user_id' => $user->id,
            'title' => '更新後の書籍',
            'author' => '更新後の著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(404);

        $response->assertJson([
            'error' => '書籍が見つかりませんでした。',
        ]);
    }

    public function test_未認証で書籍更新_apiを実行すると401エラーになる(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->putJson('/api/v1/books/'.$book->id, []);

        $response->assertStatus(401);
    }

    public function test_書籍削除_ap_iで書籍を削除できる(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => '削除対象の書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/books/'.$book->id);

        $response->assertStatus(204);

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }

    public function test_存在しない書籍_i_dを指定して削除すると404エラーになる(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/books/99999');

        $response->assertStatus(404);

        $response->assertJson([
            'error' => '書籍が見つかりませんでした。',
        ]);
    }

    public function test_未認証で書籍削除_apiを実行すると401エラーになる(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $response = $this->deleteJson('/api/v1/books/'.$book->id);

        $response->assertStatus(401);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }
}
