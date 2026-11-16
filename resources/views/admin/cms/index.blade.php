@extends('layouts.admin')

@section('title', 'CMS Pages')
@section('header', 'CMS Pages')

@section('content')
    <div class="space-y-6">
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">{{ $pages->count() }}
                    page{{ $pages->count() == 1 ? '' : 's' }}</h5>
                <a href="{{ route('admin.cms.create') }}" class="btn btn-primary btn-sm">
                    <i class="material-icons text-[16px]">note_add</i> New page
                </a>
            </div>

            @if ($pages->count())
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Page</th>
                                <th>Status</th>
                                <th>Updated</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pages as $page)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.cms.edit', $page) }}"
                                            class="font-semibold text-dark text-xs hover:text-primary transition-colors">
                                            {{ $page->title }}</a>
                                        <div class="text-[10px] text-muted">/{{ $page->slug }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $page->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $page->is_active ? 'Active' : 'Hidden' }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted">{{ $page->updated_at->diffForHumans() }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-2">
                                            <form method="POST" action="{{ route('admin.cms.toggle-active', $page) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="text-xs font-semibold {{ $page->is_active ? 'text-warning' : 'text-success' }} transition-colors">
                                                    {{ $page->is_active ? 'Hide' : 'Activate' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cms.destroy', $page) }}" x-data
                                                @submit.prevent="if (confirm('Delete this page?')) $el.submit()">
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
                    <i class="material-icons text-gray-300 text-4xl">description</i>
                    <p class="text-sm text-muted mt-2 mb-0">No CMS pages yet.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
