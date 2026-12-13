<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Менежер: номын мэдээлэл удирдах (CRUD) + хувь нэмэх. */
class BookController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $books = Book::with('authors', 'category')->withAvailability()
            ->search($request->query('q'))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('manager.books.index', ['books' => $books, 'q' => $request->query('q')]);
    }

    public function create()
    {
        return view('manager.books.form', ['book' => new Book, 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(BookRequest $request)
    {
        $book = DB::transaction(function () use ($request) {
            $book = Book::create($request->safe()->except(['authors', 'add_copies']));
            $this->syncAuthors($book, $request->validated('authors'));
            $this->addCopies($book, (int) $request->validated('add_copies'));

            return $book;
        });
        $this->flushCache();

        return redirect()->route('manager.books.index')->with('success', "«{$book->title}» нэмэгдлээ.");
    }

    public function edit(Book $book)
    {
        $book->load('authors', 'copies');

        return view('manager.books.form', ['book' => $book, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(BookRequest $request, Book $book)
    {
        DB::transaction(function () use ($request, $book) {
            $book->update($request->safe()->except(['authors', 'add_copies']));
            $this->syncAuthors($book, $request->validated('authors'));
            $this->addCopies($book, (int) $request->validated('add_copies'));
        });
        $this->flushCache();

        return redirect()->route('manager.books.index')->with('success', "«{$book->title}» шинэчлэгдлээ.");
    }

    public function destroy(Book $book)
    {
        $busy = $book->copies()->whereIn('status', [BookCopy::RESERVED, BookCopy::RENTED])->exists();
        $used = \App\Models\Reservation::whereIn('book_copy_id', $book->copies()->pluck('id'))->exists();
        if ($busy || $used) {
            return back()->with('error', 'Захиалга/түрээсийн түүхтэй номыг устгах боломжгүй.');
        }

        $book->delete();
        $this->flushCache();

        return back()->with('success', 'Ном устгагдлаа.');
    }

    /** Хувийн төлөв өөрчлөх (жишээ нь гээгдсэн гэж тэмдэглэх). */
    public function copyStatus(Request $request, BookCopy $copy)
    {
        $data = $request->validate(['status' => ['required', 'in:available,lost']]);
        if (in_array($copy->status, [BookCopy::RESERVED, BookCopy::RENTED], true)) {
            return back()->with('error', 'Захиалагдсан/түрээслэгдсэн хувийн төлвийг өөрчлөх боломжгүй.');
        }
        $copy->update($data);

        return back()->with('success', "{$copy->barcode} төлөв шинэчлэгдлээ.");
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name']],
            ['name.unique' => 'Ийм ангилал бий.', 'name.required' => 'Ангиллын нэр оруулна уу.']);
        Category::create($data);
        Cache::forget('categories');

        return back()->with('success', 'Ангилал нэмэгдлээ.');
    }

    private function syncAuthors(Book $book, string $authors): void
    {
        $ids = collect(explode(',', $authors))
            ->map(fn ($n) => trim(preg_replace('/\s+/', ' ', $n)))
            ->filter()->unique()
            ->map(fn ($n) => Author::firstOrCreate(['name' => $n])->id);

        $book->authors()->sync($ids);
    }

    private function addCopies(Book $book, int $count): void
    {
        $next = $book->copies()->count() + 1;
        for ($i = 0; $i < $count; $i++, $next++) {
            $book->copies()->create([
                'barcode' => sprintf('B%05d-%02d', $book->id, $next),
                'status' => BookCopy::AVAILABLE,
            ]);
        }
    }

    private function flushCache(): void
    {
        // Хайлтын кэшийг хүчингүй болгох: хувилбарын дугаарыг нэмэгдүүлнэ
        Cache::forever('books.version', Cache::get('books.version', 1) + 1);
        Cache::forget('categories');
    }
}
