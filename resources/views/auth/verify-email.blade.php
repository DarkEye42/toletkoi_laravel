@extends('layouts.guest')

@section('title', 'Verify Email - ToLetKoi')

@section('content')
<div class="w-full max-w-md mx-auto bg-white rounded-2xl border border-gray-100 p-8 shadow-sm">
    <h1 class="text-xl font-bold text-dark">Verify your email address</h1>
    <p class="mt-2 text-sm text-muted">
        Before continuing, please verify your email address by clicking the link we sent to
        <span class="font-semibold text-dark">{{ auth()->user()?->email }}</span>.
    </p>

    @if (session('success'))
        <div class="mt-4 rounded-xl bg-green-50 p-3 text-xs font-medium text-green-700 ring-1 ring-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="mt-6 flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark transition">
                Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-dark">
                Logout
            </button>
        </form>
    </div>
</div>
@endsection
