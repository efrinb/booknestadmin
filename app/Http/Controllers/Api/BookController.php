<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\BookService;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private BookService $bookService) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search'   => 'nullable|string|max:100',
            'genre'    => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $libraryId = $request->user()->library_id;

        $books = Book::forLibrary($libraryId)
            ->active()
            ->when($request->search, fn($q) => $q->search($request->search))
            ->when($request->genre,  fn($q) => $q->where('genre', $request->genre))
            ->withCount('copies')
            ->with('copies')
            ->paginate($request->per_page ?? 20);

        return ApiResponse::success($books);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'isbn'           => 'nullable|string|max:20',
            'title'          => 'required|string|max:255',
            'author'         => 'required|string|max:255',
            'publisher'      => 'nullable|string|max:255',
            'published_year' => 'nullable|integer|min:1000|max:' . date('Y'),
            'genre'          => 'nullable|string|max:100',
            'language'       => 'nullable|string|max:50',
            'description'    => 'nullable|string',
            'cover_url'      => 'nullable|url',
            // Copy fields
            'barcode'        => 'nullable|string|unique:book_copies,barcode',
            'condition'      => 'nullable|in:new,good,fair,damaged',
            'rack_location'  => 'nullable|string|max:50',
        ]);

        $libraryId = $request->user()->library_id;

        $result = $this->bookService->createBookWithCopy(
            bookData: $request->only(['isbn', 'title', 'author', 'publisher', 'published_year', 'genre', 'language', 'description', 'cover_url']),
            copyData: $request->only(['barcode', 'condition', 'rack_location']),
            libraryId: $libraryId
        );

        return ApiResponse::created($result, 'Book and copy created successfully');
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $book = Book::forLibrary($request->user()->library_id)
            ->with('copies')
            ->findOrFail($id);

        return ApiResponse::success($book);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'title'          => 'sometimes|string|max:255',
            'author'         => 'sometimes|string|max:255',
            'publisher'      => 'nullable|string|max:255',
            'published_year' => 'nullable|integer|min:1000|max:' . date('Y'),
            'genre'          => 'nullable|string|max:100',
            'language'       => 'nullable|string|max:50',
            'description'    => 'nullable|string',
            'cover_url'      => 'nullable|url',
            'is_active'      => 'nullable|boolean',
        ]);

        $book = Book::forLibrary($request->user()->library_id)->findOrFail($id);
        $book->update($request->only(['title', 'author', 'publisher', 'published_year', 'genre', 'language', 'description', 'cover_url', 'is_active']));

        return ApiResponse::success($book, 'Book updated successfully');
    }

    public function addCopy(Request $request, int $bookId): JsonResponse
    {
        $request->validate([
            'barcode'       => 'nullable|string|unique:book_copies,barcode',
            'condition'     => 'nullable|in:new,good,fair,damaged',
            'rack_location' => 'nullable|string|max:50',
            'notes'         => 'nullable|string',
        ]);

        $copy = $this->bookService->addCopyToExistingBook(
            bookId: $bookId,
            copyData: $request->only(['barcode', 'condition', 'rack_location', 'notes']),
            libraryId: $request->user()->library_id
        );

        return ApiResponse::created($copy->load('book'), 'Book copy added successfully');
    }

    public function lookupBarcode(Request $request): JsonResponse
    {
        $request->validate(['barcode' => 'required|string']);

        $copy = $this->bookService->findByBarcode(
            $request->barcode,
            $request->user()->library_id
        );

        if (! $copy) {
            return ApiResponse::notFound('No book copy found for this barcode.');
        }

        return ApiResponse::success($copy->load('book', 'activeTransaction.user'));
    }

    public function lookupExternal(Request $request): JsonResponse
    {
        $request->validate(['barcode' => 'required|string']);

        $data = $this->bookService->getExternalBookData($request->barcode);

        if (! $data) {
            return ApiResponse::notFound('Could not find book data for this barcode/ISBN.');
        }

        return ApiResponse::success($data);
    }
    
    public function storePending(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'          => 'required|string|max:255',
            'author'         => 'nullable|string|max:255',
            'isbn'           => 'nullable|string|max:20',
            'barcode'        => 'required|string',
            'publisher'      => 'nullable|string|max:255',
            'published_year' => 'nullable|string',
            'genre'          => 'nullable|string',
            'description'    => 'nullable|string',
            'cover_url'      => 'nullable|string',
        ]);

        $pending = \App\Models\PendingBook::create(array_merge($data, [
            'library_id' => $request->user()->library_id,
            'status'     => 'pending',
        ]));

        return ApiResponse::success($pending, 'Book data sent to admin for review.');
    }
    
}
