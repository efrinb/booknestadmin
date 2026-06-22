<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $libraryId = auth()->user()->library_id;

        $stats = [
            'books'         => Book::forLibrary($libraryId)->active()->count(),
            'members'       => User::forLibrary($libraryId)->members()->active()->count(),
            'issued_today'  => Transaction::forLibrary($libraryId)->whereDate('issued_at', today())->count(),
            'pending_fines' => Fine::forLibrary($libraryId)->pending()->sum('payable_amount'),
            'overdue_count' => Transaction::forLibrary($libraryId)->overdue()->count(),
        ];

        $overdue = Transaction::forLibrary($libraryId)
            ->overdue()
            ->with('bookCopy.book', 'user')
            ->latest('due_at')
            ->limit(5)
            ->get();

        $recent = Transaction::forLibrary($libraryId)
            ->with('bookCopy.book', 'user')
            ->latest('issued_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'overdue', 'recent'));
    }
}
