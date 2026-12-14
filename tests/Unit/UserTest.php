<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_userモデルのbooksリレーションを確認する(): void
    {
        $user = new User;

        $this->assertInstanceOf(
            HasMany::class,
            $user->books()
        );
    }

    public function test_userモデルのreviewsリレーションを確認する(): void
    {
        $user = new User;

        $this->assertInstanceOf(
            HasMany::class,
            $user->reviews()
        );
    }

    public function test_userモデルのfavorite_booksリレーションを確認する(): void
    {
        $user = new User;

        $this->assertInstanceOf(
            BelongsToMany::class,
            $user->favoriteBooks()
        );
    }

    /**
     * UserモデルのlikedReviewsリレーションを確認する
     */
    public function test_userモデルのliked_reviewsリレーションを確認する(): void
    {
        $user = new User;

        $this->assertInstanceOf(
            BelongsToMany::class,
            $user->likedReviews()
        );
    }
}
