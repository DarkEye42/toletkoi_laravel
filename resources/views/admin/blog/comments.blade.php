@extends('layouts.admin')

@section('title', 'Comments')
@section('header', 'Comment Moderation')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.blog.comments') }}"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition-colors {{ !request()->exists('approved') ? 'bg-primary text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-primary' }}">All</a>
            <a href="{{ route('admin.blog.comments', ['approved' => 1]) }}"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition-colors {{ request('approved') === '1' ? 'bg-primary text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-primary' }}">Approved</a>
            <a href="{{ route('admin.blog.comments', ['approved' => 0]) }}"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition-colors {{ request('approved') === '0' ? 'bg-primary text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-primary' }}">Pending</a>
        </div>

        <div class="card">
            @if ($comments->count())
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Comment</th>
                                <th>Post</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($comments as $comment)
                                <tr>
                                    <td class="text-xs text-dark max-w-xs">
                                        {{ Str::limit($comment->content, 90) }}
                                        <div class="text-[10px] text-muted">{{ $comment->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td class="text-xs text-muted">{{ Str::limit($comment->blogPost?->title ?? '—', 26) }}</td>
                                    <td class="text-xs text-muted">{{ Str::limit($comment->user?->name ?? '—', 16) }}</td>
                                    <td>
                                        <span class="badge {{ $comment->is_approved ? 'badge-success' : 'badge-warning' }}">
                                            {{ $comment->is_approved ? 'Approved' : 'Pending' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-end gap-2">
                                            <form method="POST" action="{{ route('admin.blog.comments.approve', $comment) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="text-xs font-semibold {{ $comment->is_approved ? 'text-warning' : 'text-success' }} transition-colors">
                                                    {{ $comment->is_approved ? 'Unapprove' : 'Approve' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.blog.comments.destroy', $comment) }}" x-data
                                                @submit.prevent="if (confirm('Delete this comment?')) $el.submit()">
                                                @csrf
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
                    <i class="material-icons text-gray-300 text-4xl">chat_bubble_outline</i>
                    <p class="text-sm text-muted mt-2 mb-0">No comments here.</p>
                </div>
            @endif
            @if ($comments->hasPages())
                <div class="card-body py-4 border-t border-gray-100">{{ $comments->links() }}</div>
            @endif
        </div>
    </div>
@endsection
