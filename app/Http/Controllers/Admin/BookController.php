<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\BookService;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private BookService $bookService) {}

    public function index(Request $request)
    {
        $books = Book::forLibrary(auth()->user()->library_id)
            ->when($request->search, fn($q) => $q->search($request->search))
            ->when($request->genre,  fn($q) => $q->where('genre', $request->genre))
            ->withCount('copies')
            ->paginate(20);

        $genres = Book::forLibrary(auth()->user()->library_id)
            ->whereNotNull('genre')
            ->distinct()
            ->pluck('genre');

        return view('admin.books.index', compact('books', 'genres'));
    }

    public function create(Request $request)
    {
        $pending = null;
        if ($request->pending_id) {
            $pending = \App\Models\PendingBook::where('id', $request->pending_id)
                ->where('library_id', auth()->user()->library_id)
                ->first();
        }
        return view('admin.books.create', compact('pending'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'          => 'required|string|max:255',
            'author'         => 'required|string|max:255',
            'isbn'           => 'nullable|string|max:20',
            'publisher'      => 'nullable|string|max:255',
            'published_year' => 'nullable|string|max:4',
            'genre'          => 'nullable|string|max:100',
            'language'       => 'nullable|string|max:50',
            'description'    => 'nullable|string',
            'barcode'        => 'nullable|string|unique:book_copies,barcode',
            'condition'      => 'nullable|in:new,good,fair,damaged',
            'rack_location'  => 'nullable|string|max:50',
            'pending_id'     => 'nullable|exists:pending_books,id',
            'cover_url'      => 'nullable|string|max:500',
        ]);

        $this->bookService->createBookWithCopy(
            $request->only(['isbn', 'title', 'author', 'publisher', 'published_year', 'genre', 'language', 'description', 'cover_url']),
            $request->only(['barcode', 'condition', 'rack_location']),
            auth()->user()->library_id
        );

        if ($request->pending_id) {
            \App\Models\PendingBook::where('id', $request->pending_id)
                ->where('library_id', auth()->user()->library_id)
                ->delete();
        }

        return redirect()->route('admin.books.index')->with('success', 'Book added successfully.');
    }

    public function show(Book $book)
    {
        $book->load(['copies' => fn($q) => $q->with('activeTransaction.user')]);
        return view('admin.books.show', compact('book'));
    }

    public function edit(Book $book)
    {
        return view('admin.books.edit', compact('book'));
    }

    public function update(Request $request, Book $book)
    {
        $request->validate([
            'title'     => 'sometimes|string|max:255',
            'author'    => 'sometimes|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);
        $book->update($request->only(['title', 'author', 'publisher', 'published_year',
            'genre', 'language', 'description', 'cover_url', 'is_active']));
        return redirect()->route('admin.books.index')->with('success', 'Book updated.');
    }

    public function storeCopy(Request $request, Book $book)
    {
        $request->validate([
            'barcode'       => 'nullable|string|unique:book_copies,barcode',
            'condition'     => 'nullable|in:new,good,fair,damaged',
            'rack_location' => 'nullable|string|max:50',
        ]);
        $this->bookService->addCopyToExistingBook(
            $book->id,
            $request->only(['barcode', 'condition', 'rack_location', 'notes']),
            auth()->user()->library_id
        );
        return back()->with('success', 'Copy added.');
    }

    public function destroyCopy(Book $book, BookCopy $copy)
    {
        if ($copy->status !== 'available') {
            return back()->with('error', 'Cannot remove a copy that is currently issued.');
        }
        $copy->delete();
        $book->decrement('total_copies');
        $book->decrement('available_copies');
        return back()->with('success', 'Copy removed.');
    }

    // AJAX barcode lookup for scan page
    public function lookupBarcode(Request $request)
    {
        $copy = BookCopy::with('book', 'activeTransaction.user')
            ->where('barcode', $request->barcode)
            ->where('library_id', auth()->user()->library_id)
            ->first();

        if (! $copy) return ApiResponse::notFound('Book copy not found.');
        return ApiResponse::success($copy);
    }
}
