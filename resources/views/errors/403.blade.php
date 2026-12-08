@extends('layouts.guest')

@section('title', '403 Access Restricted — Rak Boim')

@section('content')
    @php
        $backUrl = \Illuminate\Support\Facades\Route::has('dashboard')
            ? route('dashboard')
            : '/';
        $user = auth()->user();
    @endphp

    <div class="liquid-card glass-surface animate-glass-in rounded-[28px] p-7 sm:p-8">
        <div class="mb-6 flex items-center justify-between gap-3">
            <x-brand-logo :size="36" />
            <span class="status-pill liquid-pill font-mono text-[11px] font-bold tracking-wider">
                <span class="status-dot dot-danger"></span>
                HTTP 403
            </span>
        </div>

        <div class="liquid-inset mb-6 rounded-2xl p-5">
            <div class="obsidian-pill mb-3 flex h-11 w-11 items-center justify-center rounded-2xl text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
            </div>

            <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">Access Restricted</h1>
            <p class="mt-2 text-sm leading-relaxed text-[#4B4B50]">
                {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Your account role does not have permission to access this module.' }}
            </p>

            @if ($user)
                <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-[#52525B]">
                    <span>Signed in as:</span>
                    <span class="font-semibold text-[#1D1D1F]">{{ $user->name }}</span>
                    <span class="obsidian-pill rounded-full px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-white">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ $backUrl }}" class="btn-obsidian flex-1 px-5 py-2.5 text-xs">
                Return to Dashboard
            </a>

            @if ($user && \Illuminate\Support\Facades\Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-glass liquid-pill btn-danger-glass px-4 py-2.5 text-xs">
                        Switch Account
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
