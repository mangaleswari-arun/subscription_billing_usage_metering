@extends('layouts.auth')

@section('title', 'Create account')
@section('heading', 'Create your account')
@section('description', 'Create your account and a workspace to manage usage and billing.')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="auth-form space-y-5">
        @csrf

        <div class="auth-field">
            <label for="name" class="auth-label mb-2 block text-sm font-medium">Full name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                autocomplete="name"
                required
                autofocus
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
            @error('name')
                <p role="alert" class="auth-error mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="workspace_name" class="auth-label mb-2 block text-sm font-medium">Workspace name</label>
            <input
                id="workspace_name"
                name="workspace_name"
                type="text"
                value="{{ old('workspace_name') }}"
                autocomplete="organization"
                required
                aria-invalid="{{ $errors->has('workspace_name') ? 'true' : 'false' }}"
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
            @error('workspace_name')
                <p role="alert" class="auth-error mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="email" class="auth-label mb-2 block text-sm font-medium">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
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
                autocomplete="new-password"
                required
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
            @error('password')
                <p role="alert" class="auth-error mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation" class="auth-label mb-2 block text-sm font-medium">Confirm password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                class="auth-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-950"
            >
        </div>

        <button
            type="submit"
            class="auth-submit w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/30"
        >
            Create account
        </button>
    </form>

    <p class="auth-footer mt-6 text-center text-sm text-slate-600 dark:text-slate-400">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
            Sign in
        </a>
    </p>
@endsection
