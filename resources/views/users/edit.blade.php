@extends('layouts.app')

@section('title', 'Edit Account — Rak Boim')
@section('topbar_context', 'Manage Accounts · Update Staff Details')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('users.index') }}" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
                &larr; Back to Accounts
            </a>
        </div>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="font-mono text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                        UPDATE ACCOUNT &middot; ID #{{ $userItem->id }}
                    </span>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1D1D1F]">
                        Edit {{ $userItem->name }}
                    </h1>
                </div>

                <span class="status-pill liquid-pill">
                    <span class="status-dot {{ $userItem->is_active ? 'dot-success' : 'dot-danger' }}"></span>
                    <span>{{ $userItem->is_active ? 'Active' : 'Inactive' }}</span>
                </span>
            </div>

            @if ($errors->any())
                <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                    <span class="status-dot dot-danger mt-1"></span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('users.update', $userItem) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Full Name
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $userItem->name) }}"
                        required
                        maxlength="100"
                        class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm font-medium"
                    >
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Login Email
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $userItem->email) }}"
                        required
                        maxlength="100"
                        class="glass-input {{ $errors->has('email') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium"
                    >
                </div>

                <div>
                    <label for="role" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Operational Role
                    </label>
                    @if ($isSelf)
                        <input type="hidden" name="role" value="{{ $userItem->role }}">
                        <div class="liquid-inset flex items-center justify-between rounded-2xl px-4 py-2.5 text-xs">
                            <span class="font-semibold text-[#1D1D1F]">Owner</span>
                            <span class="font-mono text-[11px] text-[#52525B]">
                                Locked for your signed-in account
                            </span>
                        </div>
                    @else
                        <select
                            id="role"
                            name="role"
                            required
                            class="glass-input w-full cursor-pointer rounded-2xl px-4 py-2.5 text-sm font-medium"
                        >
                            @foreach ($staffRoles as $value => $label)
                                <option value="{{ $value }}" {{ old('role', $userItem->role) === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label for="edit-password" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        New Password (Optional)
                    </label>
                    <div class="relative">
                        <input
                            id="edit-password"
                            name="password"
                            type="password"
                            minlength="8"
                            placeholder="Leave blank to keep current password"
                            class="glass-input {{ $errors->has('password') ? 'is-invalid' : '' }} w-full rounded-2xl py-2.5 pl-4 pr-11 text-sm font-medium placeholder:text-[#52525B]"
                        >
                        <button
                            type="button"
                            data-toggle-password="edit-password"
                            aria-label="Show password"
                            aria-pressed="false"
                            class="t-icon-swap absolute inset-y-0 right-2 flex items-center rounded-xl px-2 text-[#52525B] transition hover:text-[#1D1D1F]"
                        >
                            <svg data-eye-open class="is-active-icon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <svg data-eye-closed class="is-hidden-icon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                <line x1="2" y1="2" x2="22" y2="22" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-[#1D1D1F]/10 pt-5">
                    <a href="{{ route('users.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">
                        Save Changes
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
