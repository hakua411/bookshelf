<?php

namespace Tests\Unit;

use App\Models\Book;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class BookTest extends TestCase
{
    public function test_bookモデルのuserリレーションを確認する(): void
    {
        $book = new Book;

        $this->assertInstanceOf(
            BelongsTo::class,
            $book->user()
        );
    }

    public function test_bookモデルのreviewsリレーションを確認する(): void
    {
        $book = new Book;

        $this->assertInstanceOf(
            HasMany::class,
            $book->reviews()
        );
    }

    public function test_bookモデルのgenresリレーションを確認する(): void
    {
        $book = new Book;

        $this->assertInstanceOf(
            BelongsToMany::class,
            $book->genres()
        );
    }

    public function test_bookモデルのfavorited_by_usersリレーションを確認する(): void
    {
        $book = new Book;

        $this->assertInstanceOf(
            BelongsToMany::class,
            $book->favoritedByUsers()
        );
    }
}
