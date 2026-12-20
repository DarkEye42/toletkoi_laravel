@extends('layouts.admin')
@section('title', $testimonial->exists ? 'Edit testimonial' : 'New testimonial')
@section('header', $testimonial->exists ? 'Edit testimonial' : 'New testimonial')
@section('content')
<form method="POST" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="max-w-2xl space-y-4 bg-white rounded-2xl border p-6 shadow-sm">
    @csrf
    @if ($testimonial->exists) @method('PATCH') @endif
    @if ($errors->any())<div class="text-sm text-red-600">{{ $errors->first() }}</div>@endif
    <div><label class="text-sm font-semibold">Name</label><input name="name" required value="{{ old('name', $testimonial->name) }}" class="form-input w-full mt-1"></div>
    <div><label class="text-sm font-semibold">Role</label><input name="role" value="{{ old('role', $testimonial->role) }}" class="form-input w-full mt-1"></div>
    <div><label class="text-sm font-semibold">Rating (1-5)</label><input name="rating" type="number" min="1" max="5" required value="{{ old('rating', $testimonial->rating ?? 5) }}" class="form-input w-full mt-1"></div>
    <div><label class="text-sm font-semibold">Text</label><textarea name="text" required rows="5" class="form-input w-full mt-1">{{ old('text', $testimonial->text) }}</textarea></div>
    <div><label class="text-sm font-semibold">Sort order</label><input name="sort_order" type="number" min="0" value="{{ old('sort_order', $testimonial->sort_order ?? 0) }}" class="form-input w-full mt-1"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $testimonial->is_published))> Published</label>
    <div class="flex gap-2"><button class="btn btn-primary btn-sm">Save</button><a href="{{ route('admin.testimonials.index') }}" class="btn btn-light btn-sm">Cancel</a></div>
</form>
@endsection
