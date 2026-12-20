@extends('layouts.admin')
@section('title', 'Careers')
@section('header', 'Careers')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-sm text-muted">Job openings shown on the public Careers page.</p>
        <div class="flex gap-2">
            <a href="{{ route('admin.careers.applications') }}" class="btn btn-light btn-sm">Applications</a>
            <a href="{{ route('admin.careers.create') }}" class="btn btn-primary btn-sm">New opening</a>
        </div>
    </div>
    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left border-b"><th class="py-3 px-4">Title</th><th class="py-3 px-4">Department</th><th class="py-3 px-4">Location</th><th class="py-3 px-4">Published</th><th class="py-3 px-4">Applications</th><th class="py-3 px-4">Actions</th></tr></thead>
            <tbody>
            @foreach ($openings as $opening)
                <tr class="border-b">
                    <td class="py-3 px-4 font-semibold">{{ $opening->title }}</td>
                    <td class="py-3 px-4">{{ $opening->department }}</td>
                    <td class="py-3 px-4">{{ $opening->location }}</td>
                    <td class="py-3 px-4">{{ $opening->is_published ? 'Yes' : 'No' }}</td>
                    <td class="py-3 px-4">{{ $opening->applications_count ?? $opening->applications()->count() }}</td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <a href="{{ route('admin.careers.edit', $opening) }}" class="text-primary underline">Edit</a>
                        <form method="POST" action="{{ route('admin.careers.destroy', $opening) }}" class="inline" onsubmit="return confirm('Delete this opening?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 underline ml-2">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $openings->links() }}
</div>
@endsection
