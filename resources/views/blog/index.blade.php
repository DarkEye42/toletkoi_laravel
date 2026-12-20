@extends('layouts.app')

@section('title', 'Article - ToLetKoi')
@section('description', 'Rental tips, market insights and property advice for tenants and landlords in Bangladesh.')

@section('content')
    <div class="bg-[#f8fafc] min-h-screen">
        <div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 lg:px-8">

            <nav class="flex items-center gap-2 text-xs text-gray-400 mb-2" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Home</a>
                <i class="material-icons text-[14px]">chevron_right</i>
                <span class="text-dark font-semibold">Article</span>
            </nav>

            <h1 class="text-xl font-bold text-dark mb-5">Article</h1>

            @if ($posts->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($posts as $post)
                        @include('components.blog-card', ['post' => $post])
                    @endforeach
                </div>

                <div class="mt-10 flex justify-center">
                    {{ $posts->links() }}
                </div>
            @else
                <div class="bg-white border border-[#e2e8f0] rounded-2xl p-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="material-icons text-gray-300 text-3xl">article</i>
                    </div>
                    <h3 class="text-lg font-bold text-dark">No articles yet</h3>
                    <p class="text-sm text-muted mt-1.5">Check back soon for rental tips and market insights.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
