@extends('layouts.admin')

@section('title', 'Funnel Analytics')
@section('header', 'Funnel Analytics')

@section('content')
<div class="space-y-6">
    <p class="text-sm text-muted">Last {{ $range }} days</p>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left border-b bg-gray-50">
                        <th class="py-3 px-4">Stage</th>
                        <th class="py-3 px-4">Hits</th>
                        <th class="py-3 px-4">Distinct sessions</th>
                        <th class="py-3 px-4">Distinct users</th>
                        <th class="py-3 px-4">Conversion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b">
                            <td class="py-3 px-4">{{ $row['stage'] }}</td>
                            <td class="py-3 px-4">{{ $row['hits'] }}</td>
                            <td class="py-3 px-4">{{ $row['distinct_sessions'] }}</td>
                            <td class="py-3 px-4">{{ $row['distinct_users'] }}</td>
                            <td class="py-3 px-4">{{ $row['conversion_rate'] === null ? '—' : number_format($row['conversion_rate'] * 100, 1).'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
