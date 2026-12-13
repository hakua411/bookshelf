<?php

namespace Tests\Unit;

use App\Models\Review;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    public function test_reviewモデルのuserリレーションを確認する(): void
    {
        $review = new Review;

        $this->assertInstanceOf(
            BelongsTo::class,
            $review->user()
        );
    }

    public function test_reviewモデルのbookリレーションを確認する(): void
    {
        $review = new Review;

        $this->assertInstanceOf(
            BelongsTo::class,
            $review->book()
        );
    }

    public function test_reviewモデルのliked_by_usersリレーションを確認する(): void
    {
        $review = new Review;

        $this->assertInstanceOf(
            BelongsToMany::class,
            $review->likedByUsers()
        );
    }
}
