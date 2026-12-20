@extends('layouts.admin')
@section('title', $opening->exists ? 'Edit opening' : 'New opening')
@section('header', $opening->exists ? 'Edit opening' : 'New opening')
@section('content')
<form method="POST" action="{{ $opening->exists ? route('admin.careers.update', $opening) : route('admin.careers.store') }}" class="max-w-2xl space-y-4 bg-white rounded-2xl border p-6 shadow-sm">
    @csrf
    @if ($opening->exists) @method('PATCH') @endif
    @if ($errors->any())<div class="text-sm text-red-600">{{ $errors->first() }}</div>@endif
    <div><label class="text-sm font-semibold">Title</label><input name="title" required value="{{ old('title', $opening->title) }}" class="form-input w-full mt-1"></div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div><label class="text-sm font-semibold">Department</label><input name="department" value="{{ old('department', $opening->department) }}" class="form-input w-full mt-1"></div>
        <div><label class="text-sm font-semibold">Location</label><input name="location" value="{{ old('location', $opening->location) }}" class="form-input w-full mt-1"></div>
        <div><label class="text-sm font-semibold">Type</label><input name="type" value="{{ old('type', $opening->type) }}" placeholder="Full-time" class="form-input w-full mt-1"></div>
    </div>
    <div><label class="text-sm font-semibold">Description</label><textarea name="description" required rows="5" class="form-input w-full mt-1">{{ old('description', $opening->description) }}</textarea></div>
    <div><label class="text-sm font-semibold">Requirements</label><textarea name="requirements" rows="4" class="form-input w-full mt-1">{{ old('requirements', $opening->requirements) }}</textarea></div>
    <div><label class="text-sm font-semibold">Sort order</label><input name="sort_order" type="number" min="0" value="{{ old('sort_order', $opening->sort_order ?? 0) }}" class="form-input w-full mt-1"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $opening->is_published))> Published</label>
    <div class="flex gap-2"><button class="btn btn-primary btn-sm">Save</button><a href="{{ route('admin.careers.index') }}" class="btn btn-light btn-sm">Cancel</a></div>
</form>
@endsection
