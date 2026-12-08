@extends('layouts.app')

@section('title', 'Account & Role Management — Rak Boim')
@section('topbar_context', 'Account & Role Management · Owner')

@section('content')
    {{-- Header & Account Summary --}}
    <section class="glass-surface animate-glass-in flex flex-wrap items-center justify-between gap-4 rounded-[24px] p-5">
        <div>
            <span class="text-[11px] font-semibold tracking-wide text-[#52525B]">
                Access Control · Owner Only
            </span>
            <h1 class="mt-0.5 text-xl font-bold tracking-tight text-[#1D1D1F]">
                Account &amp; Role Management
            </h1>
            <p class="mt-1 text-xs text-[#52525B]">
                Manage Owner, Warehouse Manager, and Cashier accounts. The currently signed-in account cannot deactivate itself.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="glass-pill rounded-full px-3 py-1.5 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                Total: {{ $summary['total'] }}
            </span>
            <span class="status-pill font-mono text-[11px] font-semibold">
                <span class="status-dot dot-success"></span>
                Active: {{ $summary['active'] }}
            </span>
            <span class="status-pill font-mono text-[11px] font-semibold">
                <span class="status-dot dot-danger"></span>
                Inactive: {{ $summary['inactive'] }}
            </span>

            <a href="{{ route('users.create') }}" class="btn-obsidian px-4 py-2.5 text-xs">
                + Add Staff
            </a>
        </div>
    </section>

    {{-- Search & Role Filter --}}
    <section class="glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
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
                        class="{{ $roleFilter === $value ? 'btn-obsidian' : 'btn-glass' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search name or email..."
                    class="glass-input w-56 rounded-full px-4 py-1.5 text-xs font-medium placeholder:text-[#52525B]"
                >
                @if ($roleFilter !== '')
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
                @endif
                <button type="submit" class="btn-glass px-3.5 py-1.5 text-xs font-semibold">
                    Search
                </button>
            </div>
        </form>
    </section>

    {{-- User Accounts Table --}}
    <section class="glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="User Accounts List">
        @if ($users->isEmpty())
            <div class="rounded-2xl border border-white/60 bg-white/40 px-6 py-10 text-center">
                <p class="text-sm font-semibold text-[#1D1D1F]">No accounts match the selected filter.</p>
                <a href="{{ route('users.index') }}" class="btn-glass mt-3 px-4 py-2 text-xs">Reset Filter</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#1D1D1F]/10 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                            <th class="whitespace-nowrap px-3 py-3">Name &amp; Login Email</th>
                            <th class="whitespace-nowrap px-3 py-3">Role</th>
                            <th class="whitespace-nowrap px-3 py-3">Assignment</th>
                            <th class="whitespace-nowrap px-3 py-3">Status</th>
                            <th class="whitespace-nowrap px-3 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1D1D1F]/8">
                        @foreach ($users as $userItem)
                            @php
                                $isSelf = $userItem->id === auth()->id();
                                $posTugas = match ($userItem->role) {
                                    \App\Models\User::ROLE_PEMILIK => 'Outlet Owner & Master Audit',
                                    \App\Models\User::ROLE_MANAJEMEN_GUDANG => 'Warehouse Operations & Approvals',
                                    default => 'Front Counter & Intake',
                                };
                            @endphp
                            <tr
                                style="--stagger-index: {{ $loop->index }}"
                                class="cascade-item transition hover:bg-white/60"
                            >
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#1D1D1F]/10 font-mono text-[11px] font-bold text-[#1D1D1F]">
                                            {{ strtoupper(substr($userItem->name, 0, 2)) }}
                                        </span>
                                        <div>
                                            <div class="font-semibold text-[#1D1D1F]">{{ $userItem->name }}</div>
                                            <div class="mt-0.5 font-mono text-[11px] text-[#52525B]">
                                                {{ $userItem->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 py-3.5">
                                    <span class="status-pill font-mono text-[10px] font-bold tracking-wider uppercase">
                                        <span class="status-dot {{ $userItem->isPemilik() ? 'dot-obsidian' : ($userItem->isManajemenGudang() ? 'dot-warning' : 'dot-success') }}"></span>
                                        <span>{{ $userItem->roleLabel() }}</span>
                                    </span>
                                </td>

                                <td class="px-3 py-3.5 text-[#52525B]">
                                    {{ $posTugas }}
                                </td>

                                <td class="px-3 py-3.5">
                                    <span class="status-pill">
                                        <span class="status-dot {{ $userItem->is_active ? 'dot-success' : 'dot-danger' }}"></span>
                                        <span>{{ $userItem->is_active ? 'Active' : 'Inactive' }}</span>
                                    </span>
                                </td>

                                <td class="px-3 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('users.edit', $userItem) }}" class="btn-glass whitespace-nowrap px-3 py-1.5 text-xs font-semibold">
                                            Edit
                                        </a>

                                        @if ($isSelf)
                                            <button
                                                type="button"
                                                disabled
                                                aria-disabled="true"
                                                title="Owner cannot deactivate their own account"
                                                class="btn-glass cursor-not-allowed whitespace-nowrap px-3 py-1.5 text-xs font-semibold opacity-60"
                                            >
                                                Your Account
                                            </button>
                                        @else
                                            <form action="{{ route('users.toggle-status', $userItem) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="btn-glass {{ $userItem->is_active ? 'btn-danger-soft' : '' }} whitespace-nowrap px-3 py-1.5 text-xs font-semibold"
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
