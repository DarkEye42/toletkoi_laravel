@extends('layouts.app')

@section('title', 'Careers')
@section('description', 'Join the ToLetKoi team. Current job openings and applications.')

@section('content')
<div class="bg-[#f8fafc] min-h-screen py-10">
    <div class="max-w-6xl mx-auto px-4">
        <div class="text-center mb-8">
            <h1 class="text-2xl md:text-3xl font-bold text-[#0f172a]">Careers at ToLetKoi</h1>
            <p class="text-sm text-[#64748b] mt-2">Help Bangladesh rent smarter. Current openings:</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($openings as $opening)
                <a href="{{ route('careers.show', $opening) }}" class="bg-white rounded-xl border border-[#e2e8f0] p-5 hover:shadow-sm transition-all block">
                    <h2 class="font-bold text-[#0f172a]">{{ $opening->title }}</h2>
                    <p class="text-xs text-[#64748b] mt-1">{{ collect([$opening->department, $opening->location, $opening->type])->filter()->implode(' · ') }}</p>
                    <p class="text-sm text-[#334155] mt-3 line-clamp-3">{{ \Illuminate\Support\Str::limit($opening->description, 180) }}</p>
                    <span class="inline-block mt-4 text-sm font-bold text-primary">View &amp; apply →</span>
                </a>
            @empty
                <p class="text-sm text-[#64748b] md:col-span-2 text-center py-10">No openings right now. Please check back soon.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
