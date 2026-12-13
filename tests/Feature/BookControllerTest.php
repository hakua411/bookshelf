<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍一覧ページが正常に表示される(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_認証ユーザーが書籍登録フォームを表示できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/books/create');

        $response->assertStatus(200);
    }

    public function test_ゲストは書籍登録フォームからログイン画面にリダイレクトされる(): void
    {
        $response = $this->get('/books/create');

        $response->assertRedirect(route('login'));
    }

    public function test_書籍詳細ページが正常に表示され、書籍タイトルが含まれる(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
        ]);

        $response = $this->get('/books/'.$book->id);

        $response->assertStatus(200);
        $response->assertSee('テスト書籍');
    }

    public function test_書籍を登録できる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => 'テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '1234567890123',
                'published_date' => '2026-12-10',
                'description' => 'テスト用の説明文',
                'image_url' => null,
                'genres' => [$genre->id],
            ]);

        $book = Book::where('isbn', '1234567890123')->first();

        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍を登録しました。');
    }

    public function test_書籍登録時に必須項目が未入力の場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), []);

        $response->assertSessionHasErrors([
            'title',
            'author',
            'isbn',
            'published_date',
            'genres',
        ]);
    }

    public function test_isb_nが13桁ではない場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => 'テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '1234567890',
                'published_date' => '2026-12-10',
                'genres' => [$genre->id],
            ]);

        $response->assertSessionHasErrors(['isbn']);
    }

    public function test_isb_nが重複している場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::factory()->create();

        // すでに登録されている書籍
        Book::factory()->create([
            'isbn' => '1234567890123',
        ]);

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => '別の書籍',
                'author' => '別の著者',
                'isbn' => '1234567890123',
                'published_date' => '2026-12-10',
                'genres' => [$genre->id],
            ]);

        $response->assertSessionHasErrors(['isbn']);
    }

    public function test_ジャンルが未選択の場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => 'テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '9876543210123',
                'published_date' => '2026-12-10',
            ]);

        $response->assertSessionHasErrors(['genres']);
    }

    public function test_存在しないジャンル_i_dを指定した場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => 'テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '9876543210123',
                'published_date' => '2026-12-10',
                'genres' => [9999],
            ]);

        $response->assertSessionHasErrors(['genres.0']);
    }

    public function test_書籍の登録者は編集画面を表示できる(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('books.edit', $book));

        $response->assertStatus(200);
    }

    public function test_他のユーザーは書籍の編集画面を表示できない(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($otherUser)
            ->get(route('books.edit', $book));

        $response->assertForbidden();
    }

    public function test_書籍の登録者は書籍を更新できる(): void
    {
        $user = User::factory()->create();

        $oldGenre = Genre::factory()->create();
        $newGenre = Genre::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
            'title' => '更新前の書籍',
        ]);

        $book->genres()->attach($oldGenre->id);

        $response = $this->actingAs($user)
            ->put(route('books.update', $book), [
                'title' => '更新後の書籍',
                'author' => '更新後の著者',
                'isbn' => $book->isbn,
                'published_date' => '2026-12-10',
                'description' => '更新後の説明文',
                'image_url' => null,
                'genres' => [$newGenre->id],
            ]);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後の書籍',
            'author' => '更新後の著者',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $newGenre->id,
        ]);

        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $oldGenre->id,
        ]);

        $response->assertRedirect(route('books.show', $book));
    }

    public function test_他のユーザーは書籍を更新できない(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
            'title' => '元の書籍',
        ]);

        $response = $this->actingAs($otherUser)
            ->put(route('books.update', $book), [
                'title' => '変更された書籍',
                'author' => '変更された著者',
                'isbn' => $book->isbn,
                'published_date' => '2026-12-10',
                'genres' => [Genre::factory()->create()->id],
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '元の書籍',
        ]);
    }

    public function test_書籍の登録者は書籍を削除できる(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->delete(route('books.destroy', $book));

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);

        $response->assertRedirect(route('books.index'));
    }

    public function test_他のユーザーは書籍を削除できない(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($otherUser)
            ->delete(route('books.destroy', $book));

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }
}
