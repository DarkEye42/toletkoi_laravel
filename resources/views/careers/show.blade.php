@extends('layouts.app')

@section('title', $opening->title)
@section('description', \Illuminate\Support\Str::limit($opening->description, 155))

@section('content')
<div class="bg-[#f8fafc] min-h-screen py-10">
    <div class="max-w-3xl mx-auto px-4">
        <a href="{{ route('careers.index') }}" class="text-sm font-bold text-primary">← All openings</a>

        <div class="bg-white rounded-xl border border-[#e2e8f0] p-6 mt-4">
            <h1 class="text-2xl font-bold text-[#0f172a]">{{ $opening->title }}</h1>
            <p class="text-sm text-[#64748b] mt-1">{{ collect([$opening->department, $opening->location, $opening->type])->filter()->implode(' · ') }}</p>
            <div class="text-sm text-[#334155] leading-relaxed mt-5 whitespace-pre-line">{{ $opening->description }}</div>
            @if ($opening->requirements)
                <h2 class="font-bold text-[#0f172a] mt-6 mb-2">Requirements</h2>
                <div class="text-sm text-[#334155] leading-relaxed whitespace-pre-line">{{ $opening->requirements }}</div>
            @endif
        </div>

        <form method="POST" action="{{ route('careers.apply', $opening) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-[#e2e8f0] p-6 mt-4 space-y-4">
            @csrf
            <h2 class="font-bold text-[#0f172a]">Apply now</h2>
            @if (session('success'))<div class="text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="text-sm text-red-600">{{ $errors->first() }}</div>@endif
            <div><label class="text-sm font-semibold">Full name</label><input name="name" required value="{{ old('name') }}" class="form-input w-full mt-1"></div>
            <div><label class="text-sm font-semibold">Email</label><input name="email" type="email" required value="{{ old('email') }}" class="form-input w-full mt-1"></div>
            <div><label class="text-sm font-semibold">Phone</label><input name="phone" value="{{ old('phone') }}" class="form-input w-full mt-1"></div>
            <div><label class="text-sm font-semibold">Cover letter</label><textarea name="cover_letter" rows="4" class="form-input w-full mt-1">{{ old('cover_letter') }}</textarea></div>
            <div><label class="text-sm font-semibold">Resume (PDF/Word, optional)</label><input name="resume" type="file" accept=".pdf,.doc,.docx" class="form-input w-full mt-1"></div>
            <button class="btn btn-primary">Submit application</button>
        </form>
    </div>
</div>
@endsection
