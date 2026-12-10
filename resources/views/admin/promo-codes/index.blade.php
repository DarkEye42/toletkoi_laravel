<!blade>
@extends('layouts.admin')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Promo Codes</h1>
    <a href="{{ route('admin.promo-codes.create') }}" class="btn-primary text-sm font-medium">Create Promo Code</a>
</div>

@if ($promoCodes->count())
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto caption-bottom">
            <thead>
                <tr class="border-b border-gray-200">
                    <th class="p-3 text-left text-sm font-medium">Code</th>
                    <th class="p-3 text-left text-sm font-medium">Type</th>
                    <th class="p-3 text-left text-sm font-medium">Value</th>
                    <th class="p-3 text-left text-sm font-medium">Applies To</th>
                    <th class="p-3 text-left text-sm font-medium">Max Redemptions</th>
                    <th class="p-3 text-left text-sm font-medium">Redeemed</th>
                    <th class="p-3 text-left text-sm font-medium">Per User Limit</th>
                    <th class="p-3 text-left text-sm font-medium">Active</th>
                    <th class="p-3 text-left text-sm font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($promoCodes as $promo)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="p-3 font-medium">{{ $promo->code }}</td>
                        <td class="p-3 text-sm">{{ $promo->type }}</td>
                        <td class="p-3 text-sm">{{ $promo->value }}</td>
                        <td class="p-3 text-sm">
                            @foreach ($promo->applies_to as $item) {{ $item }}, @endforeach
                        </td>
                        <td class="p-3 text-sm">{{ $promo->max_redemptions ?? '—' }}</td>
                        <td class="p-3 text-sm">{{ $promo->redemptions_count }}</td>
                        <td class="p-3 text-sm">{{ $promo->per_user_limit }}</td>
                        <td class="p-3 text-sm">
                            @if ($promo->is_active)
                                <span class="text-green-600">Yes</span>
                            @else
                                <span class="text-gray-500">No</span>
                            @endif
                        </td>
                        <td class="p-3 text-sm">
                            <a href="{{ route('admin.promo-codes.edit', $promo->id) }}" class="text-primary hover:underline">Edit</a>
                            <form action="{{ route('admin.promo-codes.destroy', $promo->id) }}" method="POST" class="inline">
                                @csrf @method('DELETE')
                                @can('manage promo codes')
                                    <button type="submit" class="text-danger hover:underline">Delete</button>
                                @endcan
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $promoCodes->links() }}
@else
    <p class="text-muted">No promo codes found.</p>
@endif

@push('scripts')
<script>
    // Delete confirmation
    document.querySelectorAll('form[method="POST"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to perform this action?')) {
                e.preventDefault();
            }
        });
    });
</script>
@endpush