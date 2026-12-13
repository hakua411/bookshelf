<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ランキングページにレビューのある書籍が表示される(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'ランキングテスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        Review::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても面白かったです。',
        ]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertSee('ランキングテスト書籍');
    }

    public function test_書籍が平均評価の降順で正しく並ぶ(): void
    {
        $user = User::factory()->create();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => '低評価の書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2026-01-01',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => '高評価の書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890124',
            'published_date' => '2026-01-01',
        ]);

        Review::create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'rating' => 2,
            'comment' => 'いまひとつでした。',
        ]);

        Review::create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'rating' => 5,
            'comment' => 'とても面白かったです。',
        ]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);

        $response->assertSeeInOrder([
            '高評価の書籍',
            '低評価の書籍',
        ]);
    }
}
