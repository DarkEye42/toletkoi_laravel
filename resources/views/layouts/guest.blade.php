<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex, nofollow">
    @include('components.theme-init')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ToLetKoi') - Authentication</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-light antialiased font-sans">
    <div class="fixed top-3 right-3 z-20">
        <x-theme-toggle />
    </div>
    <div class="flex min-h-full items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="w-full max-w-md">

            {{-- Logo & Welcome --}}
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-primary rounded-2xl mb-4">
                    <span class="text-3xl font-bold text-white">T</span>
                </div>
                <h2 class="text-3xl font-bold text-dark mb-2">@yield('heading', 'Welcome!')</h2>
                <p class="text-muted">@yield('subheading', 'Sign in to your account')</p>
            </div>

            {{-- Flash Messages --}}
            @if (session('status'))
                <div class="mb-4 p-3 bg-info-light border border-info text-info rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('success'))
                <div class="mb-4 p-3 bg-success-light border border-success text-success rounded-lg text-sm">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Form Card --}}
            <div class="card shadow-material-lg">
                <div class="card-body">
                    @yield('content')
                </div>
            </div>

            {{-- Footer Links --}}
            <div class="text-center text-sm text-muted mt-6">
                @yield('footer')
            </div>
        </div>
    </div>
</body>
</html>
