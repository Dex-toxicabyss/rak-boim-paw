<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Tampilkan daftar seluruh akun pengguna dengan filter pencarian & peran.
     */
    public function index(Request $request): View
    {
        $search = trim((is_string($request->query('q')) ? $request->query('q') : ''));
        $roleFilter = (is_string($request->query('role')) ? $request->query('role') : '');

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
            ], true), function ($query) use ($roleFilter): void {
                $query->where('role', $roleFilter);
            })
            ->orderByRaw("CASE WHEN role = 'pemilik' THEN 0 WHEN role = 'manajemen_gudang' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => User::count(),
            'active' => User::where('is_active', true)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'summary' => $summary,
        ]);
    }

    /**
     * Tampilkan formulir penambahan akun staf baru.
     */
    public function create(): View
    {
        return view('users.create', [
            'staffRoles' => $this->staffRoleOptions(),
        ]);
    }

    /**
     * Simpan akun staf baru (Kasir / Manajemen Gudang) ke basis data.
     */
    public function store(Request $request): RedirectResponse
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

        return redirect()
            ->route('users.index')
            ->with('success', "Account {$user->name} ({$user->roleLabel()}) was added successfully.");
    }

    /**
     * Tampilkan formulir perubahan data akun dan peran.
     */
    public function edit(User $user): View
    {
        $roleOptions = $user->isPemilik()
            ? [User::ROLE_PEMILIK => 'Owner'] + $this->staffRoleOptions()
            : $this->staffRoleOptions();

        return view('users.edit', [
            'userItem' => $user,
            'isSelf' => $user->id === auth()->id(),
            'staffRoles' => $roleOptions,
        ]);
    }

    /**
     * Perbarui data, peran, dan kata sandi opsional milik akun dengan guard proteksi diri Pemilik.
     */
    public function update(Request $request, User $user): RedirectResponse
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
            $message = 'You cannot downgrade your own Owner role.';

            return back()
                ->withInput()
                ->withErrors(['role' => $message])
                ->with('error', $message);
        }

        if (! $isSelf && $validated['role'] === User::ROLE_PEMILIK && ! $user->isPemilik()) {
            $message = 'Staff accounts can only be assigned as Warehouse Manager or Cashier.';

            return back()
                ->withInput()
                ->withErrors(['role' => $message])
                ->with('error', $message);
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

        return redirect()
            ->route('users.index')
            ->with('success', "Account details for {$user->name} were updated successfully.");
    }

    /**
     * Aktifkan atau nonaktifkan akun staf; tolak jika Pemilik mencoba menonaktifkan akun sendiri.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot deactivate your own account.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $actionLabel = $user->is_active ? 'reactivated' : 'deactivated';

        return redirect()
            ->route('users.index')
            ->with('success', "Account {$user->name} was successfully {$actionLabel}.");
    }

    /**
     * Daftar pilihan peran yang tersedia untuk akun staf.
     *
     * @return array<string, string>
     */
    private function staffRoleOptions(): array
    {
        return [
            User::ROLE_KASIR => 'Cashier',
            User::ROLE_MANAJEMEN_GUDANG => 'Warehouse Manager',
        ];
    }
}
