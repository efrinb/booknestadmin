<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BookService
{
    public function createBookWithCopy(array $bookData, array $copyData, int $libraryId): array
    {
        return DB::transaction(function () use ($bookData, $copyData, $libraryId) {
            // Only match on ISBN when one is actually provided
            if (! empty($bookData['isbn'])) {
                $book = Book::firstOrCreate(
                    ['library_id' => $libraryId, 'isbn' => $bookData['isbn']],
                    array_merge($bookData, ['library_id' => $libraryId])
                );
            } else {
                $book = Book::create(array_merge($bookData, ['library_id' => $libraryId]));
            }

            $book->increment('total_copies');
            $book->increment('available_copies');

            return compact('book');
        });
    }

    public function addCopyToExistingBook(int $bookId, array $copyData, int $libraryId): BookCopy
    {
        return DB::transaction(function () use ($bookId, $copyData, $libraryId) {
            $book = Book::where('id', $bookId)
                ->where('library_id', $libraryId)
                ->firstOrFail();

            $copy = BookCopy::create(array_merge($copyData, [
                'book_id'    => $book->id,
                'library_id' => $libraryId,
                'barcode'    => $copyData['barcode'] ?? $this->generateBarcode($book->id),
            ]));

            $book->increment('total_copies');
            $book->increment('available_copies');

            return $copy;
        });
    }

    public function findByBarcode(string $barcode, int $libraryId): ?BookCopy
    {
        // Try direct barcode match first
        $copy = BookCopy::with('book')
            ->where('barcode', $barcode)
            ->where('library_id', $libraryId)
            ->first();

        if ($copy) {
            return $copy;
        }

        // Fallback: Try matching by ISBN in the books table
        return BookCopy::with('book')
            ->whereHas('book', function ($query) use ($barcode, $libraryId) {
                $query->where('isbn', $barcode)
                      ->where('library_id', $libraryId);
            })
            ->where('library_id', $libraryId)
            ->first();
    }

    public function updateCopyStatus(BookCopy $copy, string $status): BookCopy
    {
        $copy->update(['status' => $status]);
        return $copy;
    }

    public function getExternalBookData(string $barcode): ?array
    {
        try {
            // Try Google Books API
            $response = \Illuminate\Support\Facades\Http::get("https://www.googleapis.com/books/v1/volumes?q=isbn:{$barcode}")->json();
            
            if (isset($response['items'][0]['volumeInfo'])) {
                $info = $response['items'][0]['volumeInfo'];
                return [
                    'title'          => $info['title'] ?? '',
                    'author'         => isset($info['authors']) ? implode(', ', $info['authors']) : '',
                    'publisher'      => $info['publisher'] ?? '',
                    'published_year' => isset($info['publishedDate']) ? (string) substr($info['publishedDate'], 0, 4) : null,
                    'genre'          => isset($info['categories']) ? $info['categories'][0] : '',
                    'description'    => $info['description'] ?? '',
                    'cover_url'      => $info['imageLinks']['thumbnail'] ?? '',
                    'isbn'           => $barcode,
                ];
            }

            // Fallback to Open Library
            $res = \Illuminate\Support\Facades\Http::get("https://openlibrary.org/api/books?bibkeys=ISBN:{$barcode}&format=json&jscmd=data")->json();
            $key = "ISBN:{$barcode}";
            if (isset($res[$key])) {
                $book = $res[$key];
                return [
                    'title'          => $book['title'] ?? '',
                    'author'         => isset($book['authors']) ? implode(', ', array_column($book['authors'], 'name')) : '',
                    'publisher'      => isset($book['publishers']) ? $book['publishers'][0]['name'] : '',
                    'published_year' => isset($book['publish_date']) ? (string) substr($book['publish_date'], -4) : null,
                    'genre'          => isset($book['subjects']) ? $book['subjects'][0]['name'] : '',
                    'description'    => $book['notes'] ?? '',
                    'cover_url'      => $book['cover']['large'] ?? $book['cover']['medium'] ?? '',
                    'isbn'           => $barcode,
                ];
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("External book lookup failed: " . $e->getMessage());
        }

        return null;
    }

    private function generateBarcode(int $bookId): string
    {
        return 'BC' . str_pad($bookId, 6, '0', STR_PAD_LEFT) . strtoupper(Str::random(4));
    }
}
