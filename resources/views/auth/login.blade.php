@extends('layouts.auth')

@section('title', 'Log in')
@section('heading', 'Welcome back')
@section('description', 'Sign in to manage your usage and billing.')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="auth-form space-y-5">
        @csrf

        <div class="auth-field">
            <label for="email" class="auth-label mb-2 block text-sm font-medium">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                autofocus
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
            @error('email')
                <p role="alert" class="auth-error mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password" class="auth-label mb-2 block text-sm font-medium">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
            @error('password')
                <p role="alert" class="auth-error mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember" class="auth-remember flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                @checked(old('remember'))
                class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
            >
            Remember me
        </label>

        <button
            type="submit"
            class="auth-submit w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/30"
        >
            Sign in
        </button>
    </form>

    <p class="auth-footer mt-6 text-center text-sm text-slate-600 dark:text-slate-400">
        Don't have an account?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
            Create one
        </a>
    </p>
@endsection
