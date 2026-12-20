<a href="{{ route('blog.show', $post->slug) }}" class="group bg-white rounded-2xl border border-[#e2e8f0] overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col">
    <div class="aspect-[16/10] bg-gray-100 overflow-hidden">
        @if ($post->featured_image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->featured_image) }}"
                alt="{{ $post->title }}"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                loading="lazy" decoding="async">
        @else
            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary/5 to-primary/10">
                <i class="material-icons text-primary/25 text-5xl">article</i>
            </div>
        @endif
    </div>
    <div class="p-4">
        <h3 class="font-bold text-[15px] leading-snug text-primary line-clamp-1">{{ $post->title }}</h3>
        <p class="text-sm text-[#64748b] line-clamp-2 mt-1.5 leading-relaxed">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 110) }}</p>
    </div>
</a>
