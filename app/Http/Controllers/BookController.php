<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Нийтэд нээлттэй: ном хайх, дэлгэрэнгүй харах.
 * Гүйцэтгэл: (1) AJAX хайлт — хуудас дахин ачаалахгүй
 *            (2) Cache — ангилал болон хайлтын үр дүнгийн ID-г кэшилнэ
 *            (3) withCount — N+1 асуулгаас зайлсхийнэ
 */
class BookController extends Controller
{
    public const FIELDS = ['all' => 'Бүгд', 'title' => 'Номын нэр', 'description' => 'Агуулга', 'author' => 'Зохиогч', 'isbn' => 'ISBN'];

    public function index(Request $request, LibraryService $library)
    {
        $library->expireOverdueReservations();

        // Laravel 13 нь cache-ээс PHP объект задлахыг хориглодог (config/cache.php: serializable_classes),
        // тиймээс Eloquent model биш энгийн массив хадгална.
        $categories = collect(Cache::rememberForever('categories', fn () => Category::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])
            ->all()
        ))->map(fn (array $c) => (object) $c);

        return view('books.index', [
            'categories' => $categories,
            'fields' => self::FIELDS,
            'books' => $this->results($request),
        ]);
    }

    /** AJAX: JSON дотор хэсэгчилсэн HTML буцаана. */
    public function search(Request $request)
    {
        $books = $this->results($request);

        return response()->json([
            'html' => view('books._list', ['books' => $books])->render(),
            'total' => $books->total(),
        ]);
    }

    public function show(Book $book)
    {
        $book->load('authors', 'category')->loadCount([
            'copies',
            'copies as available_count' => fn ($c) => $c->where('status', 'available'),
        ]);

        return view('books.show', compact('book'));
    }

    private function results(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'field' => ['nullable', 'in:' . implode(',', array_keys(self::FIELDS))],
            'category' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $q = $validated['q'] ?? '';
        $field = $validated['field'] ?? 'all';
        $category = $validated['category'] ?? null;
        $page = (int) ($validated['page'] ?? 1);

        // Номын мэдээлэл ховор өөрчлөгддөг тул тохирох ID-нуудыг 10 минут кэшилнэ.
        // Менежер ном засахад 'books.version' өөрчлөгдөж кэш хүчингүй болно.
        // Боломжит хувийн тоо кэшлэгдэхгүй — үргэлж шинэ.
        $version = Cache::get('books.version', 1);
        $key = 'search:' . $version . ':' . md5(json_encode([$q, $field, $category]));
        $ids = Cache::remember($key, 600, fn () => Book::query()
            ->search($q, $field)
            ->when($category, fn ($b) => $b->where('category_id', $category))
            ->orderBy('title')
            ->pluck('id')
            ->all());

        $perPage = 9;
        $pageIds = array_slice($ids, ($page - 1) * $perPage, $perPage);
        $items = Book::with('authors', 'category')->withAvailability()
            ->whereIn('id', $pageIds)->get()
            ->sortBy(fn ($b) => array_search($b->id, $pageIds))->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items, count($ids), $perPage, $page,
            ['path' => route('home'), 'query' => array_filter(['q' => $q, 'field' => $field, 'category' => $category])]
        );
    }
}
