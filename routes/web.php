<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

// 書籍一覧
Route::get('/', [BookController::class, 'index'])->name('books.index');

// 認証が必要なルート
Route::middleware('auth')->group(function () {

    // 書籍登録画面
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');

    // 書籍登録処理
    Route::post('/books', [BookController::class, 'store'])->name('books.store');

    // 書籍編集画面
    Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');

    // 書籍更新処理
    Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');

    // 書籍削除処理
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');

    // レビュー投稿処理
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store');

    // レビュー編集画面
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])
        ->name('reviews.edit');

    // レビュー更新処理
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])
        ->name('reviews.update');

    // レビュー削除処理
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');

    // お気に入り一覧
    Route::get('/favorites', [FavoriteController::class, 'index'])
        ->name('favorites.index');

    // お気に入り登録・解除
    Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])
        ->name('favorites.toggle');

    // レビューのいいね登録・解除
    Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])
        ->name('reviews.like');

    // ジャンル一覧
    Route::get('/genres', [GenreController::class, 'index'])
        ->name('genres.index');

    // ジャンル登録画面
    Route::get('/genres/create', [GenreController::class, 'create'])
        ->name('genres.create');

    // ジャンル詳細
    Route::get('/genres/{genre}', [GenreController::class, 'show'])
        ->name('genres.show');

    // ジャンル登録処理
    Route::post('/genres', [GenreController::class, 'store'])
        ->name('genres.store');

    // ジャンル編集画面
    Route::get('/genres/{genre}/edit', [GenreController::class, 'edit'])
        ->name('genres.edit');

    // ジャンル更新処理
    Route::put('/genres/{genre}', [GenreController::class, 'update'])
        ->name('genres.update');

    // ジャンル削除処理
    Route::delete('/genres/{genre}', [GenreController::class, 'destroy'])
        ->name('genres.destroy');

});

// 書籍詳細
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

// ランキング
Route::get('/ranking', [RankingController::class, 'index'])
    ->name('ranking.index');
