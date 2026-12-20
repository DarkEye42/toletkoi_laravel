<div class="testimonial-card bg-white rounded-xl border border-[#e2e8f0] p-5 w-[320px] shrink-0">
    <div class="flex items-center gap-1.5 mb-3">
        @for ($i = 1; $i <= 5; $i++)
            <i class="material-icons text-[14px] {{ $i <= ($t['rating'] ?? 5) ? 'text-primary' : 'text-[#e2e8f0]' }}">star</i>
        @endfor
    </div>
    <p class="text-[12px] text-[#334155] mb-4 leading-relaxed line-clamp-3">{{ $t['text'] }}</p>
    <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 bg-gradient-to-br from-primary to-primary-dark rounded-full flex items-center justify-center text-white text-[10px] font-bold">
            {{ mb_substr($t['name'], 0, 1) }}
        </div>
        <div>
            <p class="text-sm font-bold text-[#0f172a] leading-none">{{ $t['name'] }}</p>
            <p class="text-[10px] text-[#64748b]">{{ $t['role'] ?? '' }}</p>
        </div>
    </div>
</div>
