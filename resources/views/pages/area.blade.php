@extends('layouts.app')

@section('title', $area->name . ' - ToLetKoi')
@section('description', 'Browse rental properties in ' . $area->name . ' on ToLetKoi.')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6">
    <nav class="mb-4 text-xs text-[#64748b] flex items-center gap-1 flex-wrap" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Home</a>
        <i class="material-icons text-[12px]">chevron_right</i>
        <a href="{{ route('district.show', ['division' => $area->district->division->slug ?? $area->district->division->id, 'district' => $area->district->slug ?? $area->district->id]) }}" class="hover:text-primary transition-colors">{{ $area->district->name ?? 'District' }}</a>
        <i class="material-icons text-[12px]">chevron_right</i>
        <span class="text-[#0f172a] font-medium">{{ $area->name }}</span>
    </nav>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-[#0f172a]">{{ $area->name }}</h1>
        <p class="text-sm text-[#64748b] mt-1">Browse properties in {{ $area->name }}{{ $area->district ? ', ' . $area->district->name : '' }}</p>
    </div>

    <x-listings.category-tabs :filters="['area_id' => $area->id]" />

    @if($listings->count())
        <div class="grid-listing">
            @foreach($listings as $listing)
                <x-listings.card :listing="$listing" />
            @endforeach
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @else
        <div class="bg-white border border-[#e2e8f0] rounded-2xl p-12 text-center">
            <div class="w-16 h-16 bg-primary-light rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i class="material-icons text-primary/40 text-3xl">location_off</i>
            </div>
            <h3 class="text-lg font-bold text-[#0f172a]">No properties yet</h3>
            <p class="text-sm text-[#64748b] mt-1.5 max-w-sm mx-auto">No properties are listed in {{ $area->name }} yet. Be the first to post one.</p>
            <a href="{{ route('search') }}" class="btn btn-primary mt-5 shadow-md shadow-primary/20">
                <i class="material-icons text-[16px]">search</i> Search Nearby Areas
            </a>
        </div>
    @endif
</div>
@endsection
