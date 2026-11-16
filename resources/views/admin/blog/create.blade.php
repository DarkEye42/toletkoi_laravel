@extends('layouts.admin')

@section('title', isset($post->id) ? 'Edit Post' : 'New Post')
@section('header', isset($post->id) ? 'Edit Post' : 'New Post')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ isset($post->id) ? route('admin.blog.update', $post) : route('admin.blog.store') }}"
            class="card">
            @csrf
            @if (isset($post->id))
                @method('PUT')
            @endif
            <div class="card-body p-6 space-y-4">
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Title</label>
                    <input type="text" name="title" value="{{ old('title', $post->title) }}" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-sm font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Excerpt</label>
                    <textarea name="excerpt" rows="2" maxlength="500"
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">{{ old('excerpt', $post->excerpt) }}</textarea>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Content
                        (HTML)</label>
                    <textarea name="content" rows="14" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark font-mono focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">{{ old('content', $post->content) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Featured
                            image URL</label>
                        <input type="text" name="featured_image" value="{{ old('featured_image', $post->featured_image) }}"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                    <div>
                        <label
                            class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Status</label>
                        <select name="status"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer">
                            <option value="draft" @selected(old('status', $post->status) === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $post->status) === 'published')>Published
                            </option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Meta
                            title</label>
                        <input type="text" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Meta
                            description</label>
                        <input type="text" name="meta_description"
                            value="{{ old('meta_description', $post->meta_description) }}"
                            class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                </div>
            </div>
            <div class="card-body p-4 border-t border-gray-100 flex items-center justify-end gap-2">
                <a href="{{ route('admin.blog.index') }}" class="btn btn-secondary btn-sm">Cancel</a>
                <button type="submit"
                    class="btn btn-primary btn-sm">{{ isset($post->id) ? 'Save changes' : 'Create post' }}</button>
            </div>
        </form>
    </div>
@endsection
