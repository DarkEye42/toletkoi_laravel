@extends('layouts.admin')
@section('title', 'Testimonials')
@section('header', 'Testimonials')
@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <p class="text-sm text-muted">Homepage customer feedback. Published items appear in the auto-scroll carousel.</p>
        <a href="{{ route('admin.testimonials.create') }}" class="btn btn-primary btn-sm">New testimonial</a>
    </div>
    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left border-b"><th class="py-3 px-4">Name</th><th class="py-3 px-4">Role</th><th class="py-3 px-4">Rating</th><th class="py-3 px-4">Published</th><th class="py-3 px-4">Order</th><th class="py-3 px-4">Actions</th></tr></thead>
            <tbody>
            @foreach ($testimonials as $testimonial)
                <tr class="border-b">
                    <td class="py-3 px-4 font-semibold">{{ $testimonial->name }}</td>
                    <td class="py-3 px-4">{{ $testimonial->role }}</td>
                    <td class="py-3 px-4">{{ $testimonial->rating }}/5</td>
                    <td class="py-3 px-4">{{ $testimonial->is_published ? 'Yes' : 'No' }}</td>
                    <td class="py-3 px-4">{{ $testimonial->sort_order }}</td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <a href="{{ route('admin.testimonials.edit', $testimonial) }}" class="text-primary underline">Edit</a>
                        <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" class="inline" onsubmit="return confirm('Delete this testimonial?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 underline ml-2">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $testimonials->links() }}
</div>
@endsection
