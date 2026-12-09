@extends('layouts.guest')

@section('title', 'Sign In — Rak Boim')
@section('container_width', 'max-w-[440px]')

@section('content')
    @php
        $publicTrackingUrl = \Illuminate\Support\Facades\Route::has('public.tracking')
            ? route('public.tracking')
            : (\Illuminate\Support\Facades\Route::has('cek-cucian') ? route('cek-cucian') : '#');
    @endphp

    <div class="liquid-card glass-surface animate-glass-in rounded-[28px] p-7 sm:p-8">
        <div class="mb-6 flex items-center justify-between gap-3">
            <x-brand-logo :size="44" />
            <span class="status-pill liquid-pill font-mono text-[10px] font-semibold tracking-wider uppercase">
                <span class="status-dot dot-obsidian"></span>
                Internal Session
            </span>
        </div>

        <div class="mb-6">
            <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">Sign in to Rak Boim</h1>
            <p class="mt-1 text-xs leading-relaxed text-[#52525B]">
                Use an active Owner, Warehouse Manager, or Cashier account to manage laundry storage operations.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                <span class="status-dot dot-danger mt-1"></span>
                <span>{{ $errors->first() }}</span>
            </div>
        @elseif (session('error'))
            <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                <span class="status-dot dot-danger mt-1"></span>
                <span>{{ session('error') }}</span>
            </div>
        @elseif (session('status'))
            <div role="status" class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#15803D]/25 bg-emerald-50/85 px-4 py-3 text-xs font-medium text-[#166534]">
                <svg class="t-success-check mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                    Staff Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="name@boimlaundry.test"
                    class="glass-input {{ $errors->has('email') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-3 text-sm font-medium placeholder:text-[#52525B]"
                >
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                    Password
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="glass-input {{ ($errors->has('password') || $errors->has('email')) ? 'is-invalid' : '' }} w-full rounded-2xl py-3 pl-4 pr-11 text-sm font-medium placeholder:text-[#52525B]"
                    >
                    <button
                        type="button"
                        data-toggle-password="password"
                        aria-label="Show or hide password"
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

            <div class="flex items-center justify-between pt-0.5">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[#4B4B50]">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                        class="t-checkbox"
                    >
                    <span>Remember me</span>
                </label>

                <a
                    href="{{ $publicTrackingUrl }}"
                    class="{{ $publicTrackingUrl === '#' ? 'pointer-events-none opacity-50' : 't-arrow-nudge hover:underline' }} inline-flex items-center gap-1 text-xs font-semibold text-[#1D1D1F]"
                >
                    <span>Public Laundry Tracking</span>
                    <span class="t-arrow-icon" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <button type="submit" class="btn-obsidian mt-2 w-full py-3 text-sm">
                Sign in to Dashboard
            </button>
        </form>

        <div class="liquid-inset mt-6 rounded-2xl p-4">
            <p class="mb-2 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                Demo Seeder Accounts (Password: <span class="font-mono normal-case text-[#1D1D1F]">password123</span>)
            </p>
            <div class="space-y-1.5 font-mono text-[11px] text-[#1D1D1F]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#52525B]">Owner</span>
                    <span>pemilik@boimlaundry.test</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#52525B]">Warehouse</span>
                    <span>gudang@boimlaundry.test</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#52525B]">Cashier</span>
                    <span>kasir@boimlaundry.test</span>
                </div>
                <div class="flex items-center justify-between gap-2 text-[#991B1B]">
                    <span>Inactive (Blocked)</span>
                    <span>nonaktif@boimlaundry.test</span>
                </div>
            </div>
        </div>
    </div>
@endsection
