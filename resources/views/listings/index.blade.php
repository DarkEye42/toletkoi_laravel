@extends('layouts.app')

@section('title', 'All Properties - ToLetKoi')
@section('description', 'Browse all property listings on ToLetKoi - Bangladesh\'s trusted rental marketplace.')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6">
    <div class="page-head">
        <h1 class="text-2xl font-extrabold text-[#0f172a]">All Properties</h1>
        <p class="text-sm text-[#64748b]">{{ $listings->total() }} properties available</p>
    </div>

    <x-listings.category-tabs all-route="listings.index" />

    @if($listings->count())
        <div class="grid-listing">
            @foreach($listings as $listing)
                <x-listings.card :listing="$listing" />
            @endforeach
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @else
        <div class="rounded-2xl bg-white p-12 text-center border border-[#e2e8f0]">
            <div class="w-16 h-16 bg-primary-light rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i class="material-icons text-primary/40 text-3xl">home_work</i>
            </div>
            <h3 class="text-lg font-bold text-[#0f172a]">No properties found</h3>
            <p class="text-sm text-[#64748b] mt-1.5 max-w-sm mx-auto">Check back later or try searching with different filters.</p>
            <a href="{{ route('search') }}" class="btn btn-primary mt-5 shadow-md shadow-primary/20">
                <i class="material-icons text-[16px]">search</i> Search Properties
            </a>
        </div>
    @endif
</div>
@endsection
