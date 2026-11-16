@extends('layouts.admin')

@section('title', 'Blog')
@section('header', 'Blog Management')

@section('content')
    <div class="space-y-6">

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.blog.index') }}" class="card">
            <div class="card-body p-4 flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <i
                        class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-[18px] pointer-events-none">search</i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title or slug..."
                        class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary placeholder:text-gray-400">
                </div>
                <select name="status"
                    class="w-full sm:w-44 px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer">
                    <option value="">All statuses</option>
                    <option value="published" @selected(request('status') === 'published')>Published</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm shrink-0">Filter</button>
            </div>
        </form>

        {{-- Posts --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">
                    {{ $posts->total() }} post{{ $posts->total() == 1 ? '' : 's' }}
                    <span class="text-[10px] font-medium text-muted ml-1">
                        ({{ $counts['published'] }} published · {{ $counts['draft'] }} draft)
                    </span>
                </h5>
                <a href="{{ route('admin.blog.create') }}" class="btn btn-primary btn-sm">
                    <i class="material-icons text-[16px]">post_add</i> New post
                </a>
            </div>

            @if ($posts->count())
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Post</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($posts as $post)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.blog.edit', $post) }}"
                                            class="font-semibold text-dark text-xs hover:text-primary transition-colors line-clamp-1">
                                            {{ Str::limit($post->title, 44) }}
                                        </a>
                                        <div class="text-[10px] text-muted">/{{ $post->slug }}</div>
                                    </td>
                                    <td class="text-xs text-muted">{{ Str::limit($post->user->name ?? '—', 18) }}</td>
                                    <td>
                                        <span class="badge {{ $post->status === 'published' ? 'badge-success' : 'badge-warning' }}">
                                            {{ ucfirst($post->status) }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted">{{ number_format($post->view_count) }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-2">
                                            <form method="POST" action="{{ route('admin.blog.toggle-publish', $post) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="text-xs font-semibold {{ $post->status === 'published' ? 'text-warning hover:text-warning-dark' : 'text-success hover:text-success-dark' }} transition-colors">
                                                    {{ $post->status === 'published' ? 'Unpublish' : 'Publish' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" x-data
                                                @submit.prevent="if (confirm('Delete this post?')) $el.submit()">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-xs font-semibold text-danger hover:text-danger-dark transition-colors">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="card-body text-center py-10">
                    <i class="material-icons text-gray-300 text-4xl">article</i>
                    <p class="text-sm text-muted mt-2 mb-0">No posts match these filters.</p>
                </div>
            @endif

            @if ($posts->hasPages())
                <div class="card-body py-4 border-t border-gray-100">{{ $posts->links() }}</div>
            @endif
        </div>

        <div class="flex justify-end">
            <a href="{{ route('admin.blog.comments') }}"
                class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                Moderate comments →
            </a>
        </div>
    </div>
@endsection
