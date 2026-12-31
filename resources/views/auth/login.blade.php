@extends('layouts.guest')

@section('title', 'Sign In — Rak Boim')
@section('container_width', 'max-w-[440px]')

@section('content')
    <div class="liquid-card glass-surface animate-glass-in rounded-[28px] p-7 sm:p-8">
        <div class="mb-6">
            <x-brand-logo :size="44" />
        </div>

        <div class="mb-6">
            <h1 class="text-xl font-bold tracking-tight text-ink">Sign in to Rak Boim</h1>
            <p class="mt-1 text-pretty text-xs leading-relaxed text-muted">
                Use an active Owner, Warehouse Manager, or Cashier account to manage laundry storage operations.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-danger/25 bg-danger-surface px-4 py-3 text-xs font-medium text-danger-ink">
                <span class="status-dot dot-danger mt-1 shrink-0" aria-hidden="true"></span>
                <span>{{ $errors->first() }}</span>
            </div>
        @elseif (session('error'))
            <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-danger/25 bg-danger-surface px-4 py-3 text-xs font-medium text-danger-ink">
                <span class="status-dot dot-danger mt-1 shrink-0" aria-hidden="true"></span>
                <span>{{ session('error') }}</span>
            </div>
        @elseif (session('status'))
            <div role="status" class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-success/25 bg-success-surface px-4 py-3 text-xs font-medium text-success-ink">
                <svg class="t-success-check mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @php
            $passwordInvalid = $errors->has('password')
                || str_contains(strtolower((string) $errors->first('email')), 'password');
        @endphp

        <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold text-ink">
                    Staff Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ is_string(old('email')) ? old('email') : '' }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="name@boimlaundry.test"
                    class="glass-input {{ $errors->has('email') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-3 text-sm font-medium placeholder:text-muted"
                >
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-semibold text-ink">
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
                        class="glass-input {{ $passwordInvalid ? 'is-invalid' : '' }} w-full rounded-2xl py-3 pl-4 pr-11 text-sm font-medium placeholder:text-muted"
                    >
                    <button
                        type="button"
                        data-toggle-password="password"
                        aria-label="Show or hide password"
                        aria-pressed="false"
                        class="t-icon-swap absolute inset-y-0 right-2 flex items-center rounded-xl px-2 text-muted transition hover:text-ink"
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

            <div class="pt-0.5">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-muted">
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
            </div>

            <button type="submit" class="btn-obsidian mt-2 w-full py-3 text-sm">
                Sign in to Dashboard
            </button>
        </form>

        <div class="mt-6 space-y-2 border-t border-ink/10 pt-4">
            <p class="text-pretty text-sm text-muted">
                Need access or a password reset? Contact the laundry&nbsp;owner.
            </p>
            @if (\Illuminate\Support\Facades\Route::has('public.tracking'))
                <a
                    href="{{ route('public.tracking') }}"
                    class="t-arrow-nudge inline-flex items-center gap-1.5 text-xs font-semibold text-ink hover:underline"
                >
                    <span>Tracking a customer order? Check status</span>
                    <span class="t-arrow-icon" aria-hidden="true">&rarr;</span>
                </a>
            @endif
        </div>
    </div>
@endsection
