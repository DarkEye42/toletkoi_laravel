@extends('layouts.admin')
@section('title', 'Verification Pricing')
@section('header', 'Verification Pricing')

@section('content')
<div class="space-y-6">
    <p class="text-sm text-muted">Set the price of each verification type and control which ones are available at checkout.
        Existing verifications keep the price they were purchased at.</p>

    @foreach ($types->groupBy('kind') as $kind => $group)
        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 bg-gray-50 px-5 py-3">
                <h2 class="text-xs font-bold uppercase tracking-wide text-dark">
                    {{ $kind === \App\Models\VerificationType::KIND_TIER ? 'Verification tiers' : 'Free document types' }}
                </h2>
            </div>
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-white text-left text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Pricing</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($group as $type)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-dark">{{ $type->name }}</p>
                                <p class="text-xs text-muted">{{ $type->description }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('admin.verification-types.update', $type) }}"
                                    class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="price" value="{{ $type->price }}" min="0" max="99999"
                                        step="0.01" required aria-label="Price for {{ $type->name }}"
                                        class="w-28 rounded-lg border-gray-300 text-sm">
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-muted">
                                        <input type="checkbox" name="is_active" value="1"
                                            class="rounded border-gray-300" @checked($type->is_active)>
                                        Active
                                    </label>
                                    <button type="submit"
                                        class="rounded-lg bg-primary px-3 py-2 text-xs font-bold text-white hover:bg-primary-dark">Save</button>
                                </form>
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $type->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-muted' }}">
                                    {{ $type->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</div>
@endsection
