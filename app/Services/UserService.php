<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function register(array $data, int $libraryId): User
    {
        return User::create([
            'library_id'      => $libraryId,
            'name'            => $data['name'],
            'email'           => $data['email'],
            'phone'           => $data['phone'] ?? null,
            'password'        => Hash::make($data['password'] ?? Str::random(12)),
            'role'            => $data['role'] ?? 'member',
            'barcode'         => $data['barcode'] ?? $this->generateMemberBarcode($libraryId),
            'address'         => $data['address'] ?? null,
            'id_proof_type'   => $data['id_proof_type'] ?? null,
            'id_proof_number' => $data['id_proof_number'] ?? null,
        ]);
    }

    public function findByBarcode(string $barcode, int $libraryId): ?User
    {
        return User::where('barcode', $barcode)
            ->where('library_id', $libraryId)
            ->first();
    }

    private function generateMemberBarcode(int $libraryId): string
    {
        do {
            $barcode = 'MB' . str_pad($libraryId, 3, '0', STR_PAD_LEFT) . strtoupper(Str::random(6));
        } while (User::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
