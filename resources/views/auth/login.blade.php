@extends('layouts.app')

{{-- Staff sign-in: flat compact card on the token palette.
     @see docs/decisions/2026-12-07-saas-design-tokens.md --}}
@section('content')
<div class="min-h-screen flex flex-col items-center justify-center gap-5 px-4 bg-canvas">

    <div class="w-full max-w-sm card p-7">
        <!-- Logo & Title -->
        <div class="flex flex-col items-start gap-3 mb-6">
            <img src="{{ asset('images/logo.jpg') }}" alt="Icon Venue & Suites" class="size-11 rounded-lg object-cover border border-line">
            <div>
                <h1 class="text-xl font-semibold text-fg">Sign in to Icon Venue &amp; Suites</h1>
                <p class="text-sm text-fg-muted mt-0.5">Staff and admin access only.</p>
            </div>
        </div>

        <!-- Error messages -->
        @if($errors->any())
        <div dusk="login-errors" class="mb-4 rounded-lg px-3 py-2.5 border border-danger/30 bg-danger/10 text-sm text-danger">
            <div class="flex items-center gap-2 font-medium">
                <x-heroicon-o-exclamation-circle class="size-4" />
                <span>Access Denied</span>
            </div>
            @foreach($errors->all() as $error)
                <p class="ml-6 text-xs mt-0.5">{{ $error }}</p>
            @endforeach
        </div>
        @endif

        @if(session('success'))
        <div class="mb-4 rounded-lg px-3 py-2.5 border border-success/30 bg-success/10 text-sm text-success">
            <div class="flex items-center gap-2">
                <x-heroicon-o-check-circle class="size-4" />
                <span>{{ session('success') }}</span>
            </div>
        </div>
        @endif

        <!-- Form -->
        <form dusk="login-form" action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-fg-muted mb-1">Email</label>
                <div class="relative">
                    <x-heroicon-o-envelope class="size-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-subtle pointer-events-none" />
                    <input dusk="login-email" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                        placeholder="you@iconvenue.com"
                        class="input pl-8">
                </div>
            </div>

            <div>
                <label for="passwordInput" class="block text-sm font-medium text-fg-muted mb-1">Password</label>
                <div class="relative">
                    <x-heroicon-o-lock-closed class="size-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-subtle pointer-events-none" />
                    <input dusk="login-password" type="password" name="password" id="passwordInput" required
                        placeholder="Enter your password"
                        class="input pl-8 pr-9">
                    <button type="button" onclick="togglePassword()" aria-label="Show password"
                        class="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-fg-subtle hover:text-accent">
                        <x-heroicon-o-eye class="size-4" id="eyeIcon" />
                        <x-heroicon-o-eye-slash class="size-4 hidden" id="eyeSlashIcon" />
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" name="remember" id="remember" class="size-3.5 rounded cursor-pointer">
                <label for="remember" class="text-sm text-fg-muted cursor-pointer">Keep me signed in</label>
            </div>

            <button dusk="login-submit" type="submit" class="btn btn-primary w-full">
                Sign In
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-4" />
            </button>
        </form>
    </div>

    <p class="text-xs text-fg-subtle">Icon Venue &amp; Suites · Authorized personnel only</p>
</div>

<script>
/**
 * Shows or hides the password so staff can check what they typed.
 *
 * @see CLAUDE.md Domain rules
 */
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    document.getElementById('eyeIcon').classList.toggle('hidden', show);
    document.getElementById('eyeSlashIcon').classList.toggle('hidden', !show);
}
</script>
@endsection
