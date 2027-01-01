<?php

namespace App\Notifications;

use App\Models\ReadingPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReadingPlanReminderNotification extends Notification
{
    use Queueable;

    /**
     * 通知を作成する。
     */
    public function __construct(
        public ReadingPlan $readingPlan,
        public string $timing,
    ) {}

    /**
     * 通知の配信先を定義する。
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * データベースに保存する通知内容を定義する。
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reading_plan_id' => $this->readingPlan->id,
            'timing' => $this->timing,
            'title' => $this->title(),
            'body' => $this->body(),
        ];
    }

    /**
     * 通知タイトルを取得する。
     */
    private function title(): string
    {
        return match ($this->timing) {
            'before_3_days' => '読書計画リマインド — 期限まであと 3 日',
            'on_due_date' => '読書計画 — 本日が期限',
            'after_3_days' => '読書計画 — 期限超過 3 日経過',
            default => '読書計画のお知らせ',
        };
    }

    /**
     * 通知本文を取得する。
     */
    private function body(): string
    {
        $bookTitle = $this->readingPlan->book->title;

        return match ($this->timing) {
            'before_3_days' => "「{$bookTitle}」の期限まで残り 3 日です。\n引き続き読書を進めましょう。",

            'on_due_date' => "「{$bookTitle}」は本日が期限です。\n読了済みなら完了登録を、もう少し必要なら期限を変更してください。",

            'after_3_days' => "「{$bookTitle}」の期限から 3 日が経過しました。\n読了済みなら完了登録、続けるなら期限を変更してください。",

            default => '読書計画の期限を確認してください。',
        };
    }
}
