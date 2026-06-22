<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\FineService;
use Illuminate\Http\Request;

class FineController extends Controller
{
    public function __construct(private FineService $fineService) {}

    public function index(Request $request)
    {
        $fines = Fine::forLibrary(auth()->user()->library_id)
            ->with('user', 'transaction.bookCopy.book')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('admin.fines.index', compact('fines'));
    }

    public function show(Fine $fine)
    {
        $fine->load('user', 'transaction.bookCopy.book', 'waivedBy', 'payment');
        return view('admin.fines.show', compact('fine'));
    }

    public function pay(Request $request, Fine $fine)
    {
        $request->validate(['gateway' => 'nullable|in:razorpay,stripe,cash,manual']);
        $this->fineService->payFine($fine, ['gateway' => $request->gateway ?? 'cash']);
        return back()->with('success', "Fine of ₹{$fine->payable_amount} marked as paid.");
    }

    public function waive(Request $request, Fine $fine)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:255',
        ]);
        $this->fineService->waiveFine($fine, (float) $request->amount, auth()->id(), $request->reason);
        return back()->with('success', 'Waiver applied.');
    }
}
