<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\UserService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $userService) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search'   => 'nullable|string|max:100',
            'role'     => 'nullable|in:admin,member',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $users = User::forLibrary($request->user()->library_id)
            ->when($request->role,   fn($q) => $q->where('role', $request->role))
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%")
                    ->orWhere('barcode', $request->search);
            }))
            ->with('activeSubscription.subscription')
            ->paginate($request->per_page ?? 20);

        return ApiResponse::success($users);
    }

    public function store(Request $request): JsonResponse
    {
        $libraryId = $request->user()->library_id;

        $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => "required|email|unique:users,email,NULL,id,library_id,{$libraryId}",
            'phone'           => 'nullable|string|max:20',
            'password'        => 'required|string|min:8|confirmed',
            'role'            => 'nullable|in:admin,member',
            'barcode'         => 'nullable|string|unique:users,barcode',
            'address'         => 'nullable|string',
            'id_proof_type'   => 'nullable|string|max:50',
            'id_proof_number' => 'nullable|string|max:100',
        ]);

        $user = $this->userService->register($request->all(), $libraryId);

        return ApiResponse::created(
            $user->makeHidden(['password', 'remember_token']),
            'Member registered successfully'
        );
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $user = User::forLibrary($request->user()->library_id)
            ->with(['activeSubscription.subscription', 'transactions' => fn($q) => $q->active()->with('bookCopy.book'), 'fines' => fn($q) => $q->pending()])
            ->findOrFail($id);

        return ApiResponse::success($user);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $libraryId = $request->user()->library_id;

        $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:20',
            'address'   => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $user = User::forLibrary($libraryId)->findOrFail($id);
        $user->update($request->only(['name', 'phone', 'address', 'is_active']));

        return ApiResponse::success($user, 'Member updated successfully');
    }

    public function lookupBarcode(Request $request): JsonResponse
    {
        $request->validate(['barcode' => 'required|string']);

        $user = $this->userService->findByBarcode(
            $request->barcode,
            $request->user()->library_id
        );

        if (! $user) {
            return ApiResponse::notFound('No member found for this barcode.');
        }

        return ApiResponse::success(
            $user->load('activeSubscription.subscription', 'fines')
        );
    }
}
