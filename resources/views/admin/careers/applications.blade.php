@extends('layouts.admin')
@section('title', 'Job applications')
@section('header', 'Job applications')
@section('content')
<div class="space-y-6">
    <a href="{{ route('admin.careers.index') }}" class="text-sm text-primary underline">Back to openings</a>
    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left border-b"><th class="py-3 px-4">Applicant</th><th class="py-3 px-4">Opening</th><th class="py-3 px-4">Contact</th><th class="py-3 px-4">Status</th><th class="py-3 px-4">Resume</th></tr></thead>
            <tbody>
            @foreach ($applications as $application)
                <tr class="border-b align-top">
                    <td class="py-3 px-4 font-semibold">{{ $application->name }}<div class="text-xs text-gray-500 font-normal">{{ $application->created_at?->format('d M Y') }}</div></td>
                    <td class="py-3 px-4">{{ $application->jobOpening?->title }}</td>
                    <td class="py-3 px-4">{{ $application->email }}<br>{{ $application->phone }}</td>
                    <td class="py-3 px-4">
                        <form method="POST" action="{{ route('admin.careers.applications.update', $application) }}" class="flex gap-2">
                            @csrf @method('PATCH')
                            <select name="status" class="form-select text-sm">
                                @foreach (['pending', 'reviewed', 'hired', 'rejected'] as $status)
                                    <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary btn-sm">Save</button>
                        </form>
                    </td>
                    <td class="py-3 px-4">@if ($application->resume_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($application->resume_path) }}" target="_blank" class="text-primary underline">View</a>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $applications->links() }}
</div>
@endsection
