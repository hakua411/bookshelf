<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReadingPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ユーザーをメールアドレスで取得
        $yamada = User::where('email', 'yamada@example.com')->firstOrFail();
        $suzuki = User::where('email', 'suzuki@example.com')->firstOrFail();

        // 書籍をISBNで取得
        $books = Book::all()->keyBy('isbn');

        // 基準日を取得
        $today = Carbon::today();

        // 読書計画を作成
        $readingPlans = [
            // 1. 期限3日前のリマインド対象
            [
                'user_id' => $yamada->id,
                'book_id' => $books['9784101010014']->id,
                'target_date' => $today->copy()->addDays(3),
                'status' => 'in_progress',
                'completed_at' => null,
            ],

            // 2. 期限当日のリマインド対象
            [
                'user_id' => $yamada->id,
                'book_id' => $books['9784422100524']->id,
                'target_date' => $today->copy(),
                'status' => 'in_progress',
                'completed_at' => null,
            ],

            // 3. 期限超過3日後のリマインド対象
            [
                'user_id' => $yamada->id,
                'book_id' => $books['9784873115658']->id,
                'target_date' => $today->copy()->subDays(3),
                'status' => 'in_progress',
                'completed_at' => null,
            ],

            // 4. リマインド対象外
            [
                'user_id' => $yamada->id,
                'book_id' => $books['9784863940246']->id,
                'target_date' => $today->copy()->addDays(7),
                'status' => 'in_progress',
                'completed_at' => null,
            ],

            // 5. 完了済みの読書計画
            [
                'user_id' => $yamada->id,
                'book_id' => $books['9784101010021']->id,
                'target_date' => $today->copy()->subDays(10),
                'status' => 'completed',
                'completed_at' => $today->copy()->subDays(5),
            ],

            // 6. 別ユーザーの読書計画（認可テスト用）
            [
                'user_id' => $suzuki->id,
                'book_id' => $books['9784309226712']->id,
                'target_date' => $today->copy()->addDays(5),
                'status' => 'in_progress',
                'completed_at' => null,
            ],
        ];

        foreach ($readingPlans as $readingPlanData) {
            ReadingPlan::create($readingPlanData);
        }
    }
}
