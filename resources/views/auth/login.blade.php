@extends('layouts.app')

@section('title', 'Sign in — AI Builds My Website')

@section('content')
<div class="mx-auto flex min-h-[calc(100vh-80px)] max-w-md items-center px-4 py-12">
    <div class="card-surface w-full p-8">
        <div class="mb-6">
            <span class="inline-flex rounded-full border border-[var(--ovs-accent)] bg-[#c4dc52]/20 px-3 py-1 text-xs font-medium text-[var(--ovs-accent)]">Welcome back</span>
            <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-[var(--ovs-ink)]">Sign in to your workspace</h1>
            <p class="mt-1.5 text-sm text-[var(--ovs-ink2)]">Access your business sites, fact reviews, and published versions.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-[var(--ovs-ink)]">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[var(--ovs-ink)]">Password</label>
                <input id="password" name="password" type="password" required
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                @error('password')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-xs text-[var(--ovs-ink2)]">
                <input type="checkbox" name="remember" value="1" class="rounded border-white/20 bg-[var(--ovs-paper)] text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                Remember me
            </label>

            <button type="submit" class="btn-accent w-full rounded-xl py-3 text-sm">
                Sign in
            </button>
        </form>

        <div class="mt-6 rounded-xl border border-[var(--ovs-line)] bg-white/[0.03] p-3.5 text-xs text-[var(--ovs-ink2)]">
            <p class="font-medium text-[var(--ovs-ink)]">Seeded Demo Account (if db:seed was run):</p>
            <p class="mt-1">Email: <code class="text-[var(--ovs-accent)]">demo@aibuildsmywebsite.local</code> · Password: <code class="text-[var(--ovs-accent)]">password</code></p>
        </div>

        <p class="mt-6 text-center text-sm text-[var(--ovs-ink2)]">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-medium text-[var(--ovs-accent)] hover:underline">Create one free</a>
        </p>
    </div>
</div>
@endsection
