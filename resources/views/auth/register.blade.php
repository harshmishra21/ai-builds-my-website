@extends('layouts.app')

@section('title', 'Create Account — AI Builds My Website')

@section('content')
<div class="mx-auto flex min-h-[calc(100vh-80px)] max-w-md items-center px-4 py-12">
    <div class="card-surface w-full p-8">
        <div class="mb-6">
            <span class="inline-flex rounded-full border border-[var(--ovs-accent)] bg-[#c4dc52]/20 px-3 py-1 text-xs font-medium text-[var(--ovs-accent)]">Get started</span>
            <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-[var(--ovs-ink)]">Create your account</h1>
            <p class="mt-1.5 text-sm text-[var(--ovs-ink2)]">Start turning your business files and links into a verified website.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-[var(--ovs-ink)]">Your name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-[var(--ovs-ink)]">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[var(--ovs-ink)]">Password (min 8 chars)</label>
                <input id="password" name="password" type="password" required
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                @error('password')
                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[var(--ovs-ink)]">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
            </div>

            <button type="submit" class="btn-accent w-full rounded-xl py-3 text-sm">
                Create account & continue
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[var(--ovs-ink2)]">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-[var(--ovs-accent)] hover:underline">Sign in</a>
        </p>
    </div>
</div>
@endsection
