@extends('layouts.app')

@section('title', 'Account & Role Management — Rak Boim')
@section('topbar_context', 'Manage Accounts & Roles · Owner')

@section('content')
    {{-- Header & Account Summary (Right-Aligned Primary CTA + Uniform h-7 Summary Badges) --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="text-[11px] font-semibold tracking-wide text-muted">
                    Access Control · Owner Exclusive
                </span>
                <h1 class="mt-0.5 text-xl font-bold tracking-tight text-ink">
                    Account &amp; Role Management
                </h1>
                <p class="mt-1 text-xs text-muted">
                    Manage Owner, Warehouse Manager, and Cashier accounts. Signed-in accounts cannot deactivate themselves.
                </p>
            </div>

            <a href="{{ route('users.create') }}" class="btn-obsidian shrink-0 px-4 py-2 text-xs">
                + Add Staff
            </a>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center gap-2">
            <span class="liquid-pill glass-pill inline-flex h-7 items-center rounded-full px-3 font-mono text-[11px] font-semibold text-ink">
                Total: {{ $summary['total'] }}
            </span>
            <span class="status-pill liquid-pill h-7 px-3 font-mono text-[11px] font-semibold">
                <span class="status-dot dot-success"></span>
                Active: {{ $summary['active'] }}
            </span>
            <span class="status-pill liquid-pill h-7 px-3 font-mono text-[11px] font-semibold">
                <span class="status-dot {{ $summary['inactive'] > 0 ? 'dot-danger' : 'dot-obsidian' }}" aria-hidden="true"></span>
                Inactive: {{ $summary['inactive'] }}
            </span>
        </div>
    </section>

    {{-- Search & Role Filter Bar --}}
    <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
        <form action="{{ route('users.index') }}" method="GET" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $roleTabs = [
                        '' => 'All Roles',
                        'pemilik' => 'Owner',
                        'manajemen_gudang' => 'Warehouse Manager',
                        'kasir' => 'Cashier',
                    ];
                @endphp
                @foreach ($roleTabs as $value => $label)
                    <a
                        href="{{ route('users.index', array_filter(['role' => $value, 'q' => $search])) }}"
                        @if ($roleFilter === $value) aria-current="page" @endif
                        class="{{ $roleFilter === $value ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label for="user-search" class="sr-only">Search users</label>
                <input
                    type="search"
                    name="q"
                    id="user-search"
                    value="{{ $search }}"
                    placeholder="Name or email..."
                    class="glass-input min-w-0 flex-1 rounded-full px-4 py-1.5 text-xs font-medium placeholder:text-muted sm:w-52 sm:flex-initial"
                >
                @if ($roleFilter !== '')
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
                @endif
                <button type="submit" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                    Search
                </button>
                @if ($roleFilter !== '' || $search !== '')
                    <a href="{{ route('users.index') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Accounts Table --}}
    <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="User Accounts List">
        @if ($users->isEmpty())
            <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                <p class="text-sm font-semibold text-ink">No user accounts match the current filter.</p>
                <a href="{{ route('users.index') }}" class="btn-glass liquid-pill mt-3 px-4 py-2 text-xs">Reset Filter</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table role="table" class="responsive-table w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-ink/10 text-[11px] font-semibold tracking-wider text-muted uppercase">
                            <th class="whitespace-nowrap px-3 py-3">Name &amp; Login Email</th>
                            <th class="whitespace-nowrap px-3 py-3">Role</th>
                            <th class="whitespace-nowrap px-3 py-3">Workstation</th>
                            <th class="whitespace-nowrap px-3 py-3">Status</th>
                            <th class="whitespace-nowrap px-3 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/8">
                        @foreach ($users as $userItem)
                            @php
                                $isSelf = $userItem->id === auth()->id();
                                $nameParts = preg_split('/\s+/', trim($userItem->name)) ?: [$userItem->name];
                                $initials = count($nameParts) >= 2
                                    ? mb_strtoupper(mb_substr($nameParts[0], 0, 1).mb_substr(end($nameParts), 0, 1))
                                    : mb_strtoupper(mb_substr($userItem->name, 0, 2));
                                $workstation = match ($userItem->role) {
                                    \App\Models\User::ROLE_PEMILIK => 'Outlet Owner & Audit Master',
                                    \App\Models\User::ROLE_MANAJEMEN_GUDANG => 'Warehouse & Rack Control',
                                    default => 'Front Desk & Intake',
                                };
                            @endphp
                            <tr
                                style="--stagger-index: {{ $loop->index }}"
                                class="cascade-item transition hover:bg-white/60"
                            >
                                <td data-label="Account" class="px-3 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-ink/10 font-mono text-[11px] font-bold text-ink" aria-hidden="true">
                                            {{ $initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink">{{ $userItem->name }}</div>
                                            <div class="mt-0.5 truncate font-mono text-[11px] text-muted">
                                                {{ $userItem->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td data-label="Role" class="px-3 py-3.5">
                                    <span class="status-pill liquid-pill font-mono text-[10px] font-bold tracking-wider uppercase">
                                        <span class="status-dot {{ $userItem->isPemilik() ? 'dot-obsidian' : ($userItem->isManajemenGudang() ? 'dot-warning' : 'dot-success') }}" aria-hidden="true"></span>
                                        <span>{{ $userItem->roleLabel() }}</span>
                                    </span>
                                </td>

                                <td data-label="Workstation" class="px-3 py-3.5 text-muted">
                                    {{ $workstation }}
                                </td>

                                <td data-label="Status" class="px-3 py-3.5">
                                    <span class="status-pill liquid-pill">
                                        <span class="status-dot {{ $userItem->is_active ? 'dot-success' : 'dot-danger' }}" aria-hidden="true"></span>
                                        <span>{{ $userItem->is_active ? 'Active' : 'Inactive' }}</span>
                                    </span>
                                </td>

                                <td data-label="Actions" class="px-3 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('users.edit', $userItem) }}" class="btn-glass liquid-pill whitespace-nowrap px-3 py-1.5 text-xs font-semibold">
                                            Edit
                                        </a>

                                        @if ($isSelf)
                                            <button
                                                type="button"
                                                disabled
                                                aria-disabled="true"
                                                title="Owner cannot deactivate their own account"
                                                class="btn-glass liquid-pill cursor-not-allowed whitespace-nowrap px-3 py-1.5 text-xs font-semibold opacity-60"
                                            >
                                                Your Account
                                            </button>
                                        @else
                                            <form
                                                action="{{ route('users.toggle-status', $userItem) }}"
                                                method="POST"
                                                data-confirm-toggle-form
                                                data-next-action="{{ $userItem->is_active ? 'deactivate' : 'activate' }}"
                                                data-user-name="{{ $userItem->name }}"
                                                data-user-email="{{ $userItem->email }}"
                                                data-user-role="{{ $userItem->roleLabel() }}"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="btn-glass liquid-pill {{ $userItem->is_active ? 'btn-danger-soft' : '' }} whitespace-nowrap px-3 py-1.5 text-xs font-semibold"
                                                >
                                                    {{ $userItem->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@push('modals')
    {{-- Tier 3: Unified Liquid Glass Confirmation Modal (#confirm-status-modal) --}}
    <div
        id="confirm-status-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-status-title"
        aria-hidden="true"
        class="t-modal-backdrop"
    >
        <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
            <div class="flex items-start gap-3">
                <span class="liquid-pill flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-danger/30 font-mono text-sm font-bold text-danger" aria-hidden="true">
                    !
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="confirm-status-title" data-confirm-title class="text-base font-bold tracking-tight text-ink">
                        Deactivate Staff Account?
                    </h2>
                    <p class="mt-0.5 text-[11px] font-medium text-muted">
                        Account Access Guard &middot; Owner Confirmation
                    </p>
                </div>
            </div>

            <div class="liquid-inset mt-4 rounded-2xl p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span data-confirm-name class="truncate text-xs font-bold text-ink">Staff Account</span>
                    <span data-confirm-role class="obsidian-pill rounded-full px-2.5 py-0.5 font-mono text-[9px] font-bold tracking-wider text-white uppercase">
                        STAFF
                    </span>
                </div>
                <p data-confirm-email class="mt-1 truncate font-mono text-[11px] text-muted"></p>
                <div class="mt-2.5 flex items-center gap-2 text-xs">
                    <span data-confirm-next-dot class="status-dot dot-danger"></span>
                    <span data-confirm-next-label class="font-semibold text-danger-ink">Inactive (Sign-in blocked)</span>
                </div>
            </div>

            <p data-confirm-copy class="mt-3 text-xs leading-relaxed text-muted">
                Deactivated accounts are immediately prevented from signing in across all sessions.
            </p>

            <div class="mt-5 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    data-modal-close
                    data-modal-autofocus
                    class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    data-confirm-submit-btn
                    class="btn-obsidian cursor-pointer px-4 py-2 text-xs font-semibold"
                >
                    Confirm
                </button>
            </div>
        </div>
    </div>
@endpush
