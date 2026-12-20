@extends('layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' - ToLetKoi')
@section('description', $post->meta_description ?: ($post->excerpt ?: Str::limit(strip_tags($post->content), 155)))
@section('og_title', $post->meta_title ?: $post->title)
@section('og_description', $post->meta_description ?: ($post->excerpt ?: Str::limit(strip_tags($post->content), 155)))
@if ($post->featured_image)
    @section('og_image', Storage::disk('public')->url($post->featured_image))
@endif

@push('styles')
    <style>
        .article-body { line-height: 1.85; color: #334155; font-size: 0.92rem; }
        .article-body h2 { font-size: 1.3rem; font-weight: 700; margin: 1.8rem 0 0.7rem; color: #0f172a; line-height: 1.4; }
        .article-body h3 { font-size: 1.05rem; font-weight: 700; margin: 1.4rem 0 0.5rem; color: #0f172a; }
        .article-body p { margin-bottom: 0.95rem; }
        .article-body ul, .article-body ol { margin: 1rem 0 1rem 1.4rem; }
        .article-body ul { list-style: disc; }
        .article-body ol { list-style: decimal; }
        .article-body li { margin-bottom: 0.4rem; }
        .article-body a { color: var(--color-primary); text-decoration: underline; }
        .article-body img { border-radius: 0.9rem; margin: 1.25rem 0; max-width: 100%; height: auto; }
        .article-body blockquote { border-left: 4px solid var(--color-primary); background: #f8fafc; padding: 0.9rem 1.1rem; border-radius: 0 0.75rem 0.75rem 0; margin: 1.25rem 0; color: #475569; }
        .article-body table { width: 100%; border-collapse: collapse; margin: 1.25rem 0; font-size: 0.85rem; }
        .article-body th, .article-body td { border: 1px solid #e2e8f0; padding: 0.5rem 0.7rem; text-align: left; }
    </style>
@endpush

@section('content')
    <div class="bg-[#f8fafc] min-h-screen">
        <div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 lg:px-8">

            <nav class="flex items-center gap-2 text-xs text-gray-400 mb-2" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Home</a>
                <i class="material-icons text-[14px]">chevron_right</i>
                <a href="{{ route('blog.index') }}" class="hover:text-primary transition-colors">Article</a>
                <i class="material-icons text-[14px]">chevron_right</i>
                <span class="text-dark font-medium truncate">{{ Str::limit($post->title, 45) }}</span>
            </nav>

            <div class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-6 items-start">
                {{-- Main article --}}
                <article class="min-w-0">
                    <h1 class="text-xl md:text-2xl font-extrabold text-dark leading-snug mb-4">{{ $post->title }}</h1>

                    <div class="bg-white rounded-2xl border border-[#e2e8f0] overflow-hidden">
                        @if ($post->featured_image)
                            <div class="aspect-[16/9] bg-gray-100 overflow-hidden">
                                <img src="{{ Storage::disk('public')->url($post->featured_image) }}" alt="{{ $post->title }}"
                                    class="w-full h-full object-cover" loading="eager" fetchpriority="high" decoding="async">
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-3 px-5 py-2.5 border-b border-gray-100 text-[11px] text-gray-400">
                            <span class="flex items-center gap-1.5">
                                <i class="material-icons text-[13px]">schedule</i>
                                Last updated: {{ $post->published_at?->format('d M, Y') }} ({{ $post->published_at?->diffForHumans() }})
                            </span>
                            <span class="flex items-center gap-1.5">
                                <i class="material-icons text-[13px]">visibility</i>
                                {{ number_format($post->view_count) }} views
                            </span>
                        </div>

                        <div class="px-5 py-5 md:px-7 md:py-6">
                            @if ($post->excerpt)
                                <p class="text-[15px] text-dark font-medium leading-relaxed mb-4">{{ $post->excerpt }}</p>
                            @endif

                            <div class="article-body">
                                {!! $post->content !!}
                            </div>

                            @if (!empty($post->tags))
                                <div class="flex flex-wrap items-center gap-2 mt-8 pt-5 border-t border-gray-100">
                                    <i class="material-icons text-gray-300 text-[16px]">local_offer</i>
                                    @foreach ((array) $post->tags as $tag)
                                        <span class="badge badge-dark">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Comments --}}
                    <section class="bg-white rounded-2xl border border-[#e2e8f0] p-5 mt-5">
                        <h2 class="text-sm font-bold text-dark mb-4">Comments ({{ $comments->count() }})</h2>

                        <div class="space-y-4 mb-6">
                            @forelse ($comments as $comment)
                                <div class="flex gap-3">
                                    <span class="w-8 h-8 shrink-0 rounded-full bg-primary/10 text-primary flex items-center justify-center text-xs font-bold">{{ mb_substr($comment->user?->name ?? 'U', 0, 1) }}</span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-dark">{{ $comment->user?->name ?? 'User' }} <span class="font-normal text-gray-400">· {{ $comment->created_at?->diffForHumans() }}</span></p>
                                        <p class="text-sm text-[#334155] leading-relaxed mt-0.5">{{ $comment->content }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-400">No comments yet. Be the first to share your thoughts.</p>
                            @endforelse
                        </div>

                        @auth
                        <form method="POST" action="{{ route('blog.comments.store', $post->slug) }}" class="border-t border-gray-100 pt-4">
                            @csrf
                            @if (session('success'))<div class="text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2 mb-3">{{ session('success') }}</div>@endif
                            @if ($errors->any())<div class="text-sm text-red-600 mb-3">{{ $errors->first() }}</div>@endif
                            <div class="flex gap-2">
                                <input name="content" required placeholder="Write a comment..." value="{{ old('content') }}" class="form-input flex-1 text-sm">
                                <button class="btn btn-primary btn-sm shrink-0" aria-label="Post comment"><i class="material-icons text-[16px]">send</i></button>
                            </div>
                        </form>
                        @else
                            <p class="border-t border-gray-100 pt-4 text-sm text-gray-500"><a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Log in</a> to join the discussion.</p>
                        @endauth
                    </section>
                </article>

                {{-- Related rail --}}
                <aside class="lg:sticky lg:top-24">
                    <h2 class="text-sm font-bold text-dark mb-3">Related Articles</h2>
                    @if ($related->count())
                        <div class="grid grid-cols-2 lg:grid-cols-2 gap-3">
                            @foreach ($related as $item)
                                <a href="{{ route('blog.show', $item->slug) }}" class="group bg-white rounded-xl border border-[#e2e8f0] overflow-hidden hover:shadow-sm transition-all block">
                                    <div class="aspect-[16/10] bg-gray-100 overflow-hidden">
                                        @if ($item->featured_image)
                                            <img src="{{ Storage::disk('public')->url($item->featured_image) }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" decoding="async">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary/5 to-primary/10"><i class="material-icons text-primary/25 text-3xl">article</i></div>
                                        @endif
                                    </div>
                                    <div class="p-2.5">
                                        <h3 class="text-xs font-bold text-primary leading-snug line-clamp-2">{{ $item->title }}</h3>
                                        <p class="text-[11px] text-[#64748b] leading-snug line-clamp-2 mt-1">{{ $item->excerpt ?: Str::limit(strip_tags($item->content), 70) }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    {{-- Share --}}
                    <div class="flex lg:flex-col gap-2 mt-5" aria-label="Share this article">
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}" target="_blank" rel="noopener" aria-label="Share on Facebook" class="w-9 h-9 rounded-full bg-white border border-[#e2e8f0] text-[#64748b] hover:text-primary hover:border-primary flex items-center justify-center transition-colors"><i class="material-icons text-[16px]">facebook</i></a>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(request()->url()) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener" aria-label="Share on X" class="w-9 h-9 rounded-full bg-white border border-[#e2e8f0] text-[#64748b] hover:text-primary hover:border-primary flex items-center justify-center transition-colors"><i class="material-icons text-[16px]">share</i></a>
                        <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . request()->url()) }}" target="_blank" rel="noopener" aria-label="Share on WhatsApp" class="w-9 h-9 rounded-full bg-white border border-[#e2e8f0] text-[#64748b] hover:text-primary hover:border-primary flex items-center justify-center transition-colors"><i class="material-icons text-[16px]">chat</i></a>
                        <a href="https://telegram.me/share/url?url={{ urlencode(request()->url()) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener" aria-label="Share on Telegram" class="w-9 h-9 rounded-full bg-white border border-[#e2e8f0] text-[#64748b] hover:text-primary hover:border-primary flex items-center justify-center transition-colors"><i class="material-icons text-[16px]">send</i></a>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
