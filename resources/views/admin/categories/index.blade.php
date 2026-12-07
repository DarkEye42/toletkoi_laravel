@extends('layouts.admin')

@section('title', 'Property Categories')
@section('header', 'Property Categories & Subtypes')

@section('content')
<div class="space-y-6 max-w-5xl">
    {{-- Add New Category --}}
    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark mb-0">Add Property Category</h5>
        </div>
        <form method="POST" action="{{ route('admin.categories.types.store') }}" class="card-body grid gap-4 sm:grid-cols-4 items-end">
            @csrf
            <div>
                <label class="label">Name (EN) *</label>
                <input type="text" name="name" required placeholder="e.g. Sublet" class="input">
            </div>
            <div>
                <label class="label">Name (BN) *</label>
                <input type="text" name="name_bn" required placeholder="সাবলেট" class="input">
            </div>
            <div>
                <label class="label">Material Icon</label>
                <input type="text" name="icon" value="apartment" class="input">
            </div>
            <div>
                <button type="submit" class="btn btn-primary w-full">Add Category</button>
            </div>
        </form>
    </div>

    {{-- Existing Categories --}}
    <div class="space-y-4">
        @foreach($propertyTypes as $type)
            <div class="card">
                <div class="card-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <i class="material-icons text-primary">{{ $type->icon ?? 'apartment' }}</i>
                            <h5 class="text-base font-bold text-dark mb-0">{{ $type->name }} ({{ $type->name_bn }})</h5>
                            <span class="badge {{ $type->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $type->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="text-xs text-muted mt-1 mb-0">Slug: <code>{{ $type->slug }}</code> · {{ $type->listings_count }} listings</p>
                    </div>
                    <form method="POST" action="{{ route('admin.categories.types.toggle', $type) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $type->is_active ? 'btn-light' : 'btn-primary' }}">
                            {{ $type->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </div>

                <div class="card-body space-y-4">
                    {{-- Subtypes --}}
                    <div class="flex flex-wrap gap-2">
                        @forelse($type->subtypes as $subtype)
                            <form method="POST" action="{{ route('admin.categories.subtypes.toggle', $subtype) }}" class="inline">
                                @csrf
                                <button type="submit" title="Toggle subtype active state"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $subtype->is_active ? 'border-gray-200 bg-gray-50 text-dark hover:border-primary' : 'border-red-200 bg-red-50 text-red-700' }}">
                                    <span>{{ $subtype->name }} ({{ $subtype->name_bn }})</span>
                                    <span class="text-[10px] opacity-70">{{ $subtype->is_active ? '●' : '○' }}</span>
                                </button>
                            </form>
                        @empty
                            <p class="text-xs text-muted mb-0">No subtypes yet.</p>
                        @endforelse
                    </div>

                    {{-- Add Subtype --}}
                    <form method="POST" action="{{ route('admin.categories.subtypes.store', $type) }}" class="flex flex-wrap gap-2 pt-3 border-t border-gray-100">
                        @csrf
                        <input type="text" name="name" required placeholder="New subtype (EN)" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                        <input type="text" name="name_bn" required placeholder="সাবটাইপ (BN)" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                        <button type="submit" class="btn btn-light btn-sm">Add Subtype</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
