@extends('layouts.admin')

@section('title', isset($page->id) ? 'Edit Page' : 'New Page')
@section('header', isset($page->id) ? 'Edit Page' : 'New Page')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ isset($page->id) ? route('admin.cms.update', $page) : route('admin.cms.store') }}"
            class="card">
            @csrf
            @if (isset($page->id))
                @method('PUT')
            @endif
            <div class="card-body p-6 space-y-4">
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Title</label>
                    <input type="text" name="title" value="{{ old('title', $page->title) }}" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-sm font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Content
                        (HTML)</label>
                    <textarea name="content" rows="16" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark font-mono focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">{{ old('content', $page->content) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Meta
                            title</label>
                        <input type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Meta
                            description</label>
                        <input type="text" name="meta_description"
                            value="{{ old('meta_description', $page->meta_description) }}"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-600 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active ?? true))
                        class="rounded border-gray-300 text-primary focus:ring-primary/20">
                    Page is active (visible publicly)
                </label>
            </div>
            <div class="card-body p-4 border-t border-gray-100 flex items-center justify-end gap-2">
                <a href="{{ route('admin.cms.index') }}" class="btn btn-secondary btn-sm">Cancel</a>
                <button type="submit"
                    class="btn btn-primary btn-sm">{{ isset($page->id) ? 'Save changes' : 'Create page' }}</button>
            </div>
        </form>
    </div>
@endsection
