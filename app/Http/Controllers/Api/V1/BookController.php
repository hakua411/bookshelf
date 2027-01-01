<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;

class BookController extends Controller
{
    /**
     * 書籍一覧を取得する
     */
    public function index(IndexBookRequest $request)
    {
        $validated = $request->validated();

        $perPage = $validated['per_page'] ?? 20;

        $books = Book::with('genres')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->when(isset($validated['keyword']), function ($query) use ($validated) {
                $keyword = $validated['keyword'];

                $query->where(function ($query) use ($keyword) {
                    $query->where('title', 'LIKE', "%{$keyword}%")
                        ->orWhere('author', 'LIKE', "%{$keyword}%");
                });
            })
            ->when(isset($validated['genre_id']), function ($query) use ($validated) {
                $query->whereHas('genres', function ($query) use ($validated) {
                    $query->where('genres.id', $validated['genre_id']);
                });
            })
            ->latest()
            ->paginate($perPage);

        return BookResource::collection($books);
    }

    /**
     * 書籍を登録する
     */
    public function store(StoreBookRequest $request)
    {
        $validated = $request->validated();

        // ジャンルIDを取り出す
        $genres = $validated['genres'];

        // 認証済みユーザーのIDを登録者IDに設定
        $validated['user_id'] = $request->user()->id;

        // 書籍情報を登録
        unset($validated['genres']);
        $book = Book::create($validated);

        // ジャンルを紐づける
        $book->genres()->sync($genres);

        // 登録した書籍の詳細情報を取得
        $book->load([
            'genres',
            'reviews.user',
        ])->loadCount('reviews')
            ->loadAvg('reviews', 'rating');

        // 201 Created を返す
        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 書籍詳細を取得する
     */
    public function show(Book $book)
    {
        $book->load([
            'genres',
            'reviews.user',
        ]);

        $book->loadCount('reviews');
        $book->loadAvg('reviews', 'rating');

        return new BookResource($book);
    }

    /**
     * 書籍情報を更新する
     */
    public function update(UpdateBookRequest $request, Book $book)
    {
        $this->authorize('update', $book);

        $validated = $request->validated();

        // ジャンルIDを取り出す
        $genres = $validated['genres'];

        // 書籍情報を更新
        unset($validated['genres']);
        $book->update($validated);

        // ジャンルを更新
        $book->genres()->sync($genres);

        // 更新後の書籍情報を取得
        $book->load([
            'genres',
            'reviews.user',
        ])->loadCount('reviews')
            ->loadAvg('reviews', 'rating');

        // BookResourceで返す
        return new BookResource($book);
    }

    /**
     * 書籍を削除する
     */
    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);

        $book->delete();

        return response()->noContent();
    }
}
