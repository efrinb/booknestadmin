<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PendingBook;
use Illuminate\Http\Request;

class PendingBookController extends Controller
{
    public function index()
    {
        $pendingBooks = PendingBook::where('library_id', auth()->user()->library_id)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($pending) {
                $pending->is_already_added = \App\Models\Book::where('library_id', $pending->library_id)
                    ->where(function($q) use ($pending) {
                        if ($pending->isbn) $q->where('isbn', $pending->isbn);
                        if ($pending->barcode) $q->orWhere('isbn', $pending->barcode); // ISBN might be in barcode field
                    })->exists();
                return $pending;
            });

        return view('admin.books.pending', compact('pendingBooks'));
    }

    public function count()
    {
        $count = PendingBook::where('library_id', auth()->user()->library_id)
            ->where('status', 'pending')
            ->count();
            
        return response()->json(['count' => $count]);
    }

    public function destroy(PendingBook $pendingBook)
    {
        $this->authorizeLibrary($pendingBook->library_id);
        $pendingBook->delete();
        return back()->with('success', 'Pending scan removed.');
    }

    private function authorizeLibrary(int $libraryId)
    {
        if (auth()->user()->library_id !== $libraryId) {
            abort(403);
        }
    }
}
