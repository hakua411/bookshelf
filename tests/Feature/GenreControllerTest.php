<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ログインユーザーはジャンル一覧画面を表示できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('genres.index'));

        $response->assertStatus(200);
    }

    public function test_ゲストはジャンル一覧画面を表示できない(): void
    {
        $response = $this->get(route('genres.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_ログインユーザーはジャンル登録画面を表示できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('genres.create'));

        $response->assertStatus(200);
    }

    public function test_ゲストはジャンル登録画面を表示できない(): void
    {
        $response = $this->get(route('genres.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_ログインユーザーはジャンルを登録できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => 'テストジャンル',
            ]);

        $this->assertDatabaseHas('genres', [
            'name' => 'テストジャンル',
        ]);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを作成しました。');
    }

    public function test_ジャンル名が未入力の場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => '',
            ]);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_ジャンル名が255文字以内なら登録できる(): void
    {
        $user = User::factory()->create();

        $name = str_repeat('あ', 255);

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => $name,
            ]);

        $this->assertDatabaseHas('genres', [
            'name' => $name,
        ]);

        $response->assertRedirect(route('genres.index'));
    }

    public function test_ジャンル名が256文字以上の場合はエラーになる(): void
    {
        $user = User::factory()->create();

        $name = str_repeat('あ', 256);

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => $name,
            ]);

        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseMissing('genres', [
            'name' => $name,
        ]);
    }

    public function test_既に登録されているジャンル名では登録できない(): void
    {
        $user = User::factory()->create();

        Genre::create([
            'name' => '小説',
        ]);

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => '小説',
            ]);

        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('genres', 1);
    }

    public function test_ジャンル名が重複した場合は指定したエラーメッセージが返る(): void
    {
        $user = User::factory()->create();

        Genre::create([
            'name' => '小説',
        ]);

        $response = $this->actingAs($user)
            ->from(route('genres.create'))
            ->post(route('genres.store'), [
                'name' => '小説',
            ]);

        $response->assertSessionHasErrors([
            'name' => 'そのジャンル名は既に使用されています。',
        ]);
    }

    public function test_ジャンル詳細画面に紐づく書籍タイトルが表示される(): void
    {
        $user = User::factory()->create();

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

        $response = $this->actingAs($user)
            ->get(route('genres.show', $genre));

        $response->assertStatus(200);
        $response->assertSee('テスト書籍');
    }

    public function test_ログインユーザーはジャンル編集画面を表示できる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->actingAs($user)
            ->get(route('genres.edit', $genre));

        $response->assertStatus(200);
    }

    public function test_ゲストはジャンル編集画面を表示できない(): void
    {
        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->get(route('genres.edit', $genre));

        $response->assertRedirect(route('login'));
    }

    public function test_ログインユーザーはジャンル名を更新できる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $response = $this->actingAs($user)
            ->put(route('genres.update', $genre), [
                'name' => 'ミステリー',
            ]);

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => 'ミステリー',
        ]);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
    }

    public function test_書籍が紐付いているジャンルは削除できない(): void
    {
        $user = User::factory()->create();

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

        $response = $this->actingAs($user)
            ->delete(route('genres.destroy', $genre));

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '小説',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'このジャンルには書籍が紐付いているため削除できません。');
    }

    public function test_書籍が紐付いていないジャンルは削除できる(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '旅行',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('genres.destroy', $genre));

        $this->assertDatabaseMissing('genres', [
            'id' => $genre->id,
        ]);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを削除しました。');
    }
}
