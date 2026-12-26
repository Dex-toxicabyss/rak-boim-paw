<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna dengan filter pencarian (?q=) dan peran (?role=).
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim(is_string($request->query('q')) ? $request->query('q') : '');
        $roleFilter = is_string($request->query('role')) ? $request->query('role') : '';

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when(in_array($roleFilter, [
                User::ROLE_PEMILIK,
                User::ROLE_MANAJEMEN_GUDANG,
                User::ROLE_KASIR,
            ], true), fn ($query) => $query->where('role', $roleFilter))
            ->orderByRaw("CASE WHEN role = 'pemilik' THEN 0 WHEN role = 'manajemen_gudang' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => $this->formatUser($u, $request->user()?->id));

        return response()->json([
            'summary' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
            ],
            'data' => $users->values()->all(),
        ]);
    }

    /**
     * Tampilkan detail satu akun pengguna.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        return response()->json([
            'data' => $this->formatUser($user, $request->user()?->id),
        ]);
    }

    /**
     * Tambah akun staf baru (Kasir atau Manajemen Gudang).
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'role' => ['required', Rule::in([User::ROLE_MANAJEMEN_GUDANG, User::ROLE_KASIR])],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already in use by another account.',
            'role.in' => 'New staff role must be Warehouse Manager or Cashier.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'message' => "Account {$user->name} ({$user->roleLabel()}) was added successfully.",
            'data' => $this->formatUser($user, $request->user()?->id),
        ], 201);
    }

    /**
     * Perbarui data akun dengan guard proteksi diri Pemilik dan larangan promosi staf ke Pemilik.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $isSelf = $user->id === $request->user()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_PEMILIK, User::ROLE_MANAJEMEN_GUDANG, User::ROLE_KASIR])],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already in use by another account.',
            'role.in' => 'Invalid role selected.',
            'password.min' => 'New password must be at least 8 characters.',
        ]);

        if ($isSelf && $validated['role'] !== User::ROLE_PEMILIK) {
            return response()->json([
                'message' => 'You cannot downgrade your own Owner role.',
                'errors' => ['role' => ['You cannot downgrade your own Owner role.']],
            ], 422);
        }

        if (! $isSelf && $validated['role'] === User::ROLE_PEMILIK && ! $user->isPemilik()) {
            return response()->json([
                'message' => 'Staff accounts can only be assigned as Warehouse Manager or Cashier.',
                'errors' => ['role' => ['Staff accounts can only be assigned as Warehouse Manager or Cashier.']],
            ], 422);
        }

        $payload = [
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'role' => $isSelf ? User::ROLE_PEMILIK : $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return response()->json([
            'message' => "Account details for {$user->name} were updated successfully.",
            'data' => $this->formatUser($user->fresh(), $request->user()?->id),
        ]);
    }

    /**
     * Aktifkan/nonaktifkan akun staf; cabut semua token saat dinonaktifkan.
     */
    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 422);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $actionLabel = $user->is_active ? 'reactivated' : 'deactivated';

        return response()->json([
            'message' => "Account {$user->name} was successfully {$actionLabel}.",
            'data' => $this->formatUser($user, $request->user()?->id),
        ]);
    }

    /**
     * Format data akun pengguna untuk respons JSON.
     *
     * @return array<string, mixed>
     */
    private function formatUser(User $user, ?int $currentUserId): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'is_active' => (bool) $user->is_active,
            'is_self' => $currentUserId !== null && $user->id === $currentUserId,
        ];
    }
}
