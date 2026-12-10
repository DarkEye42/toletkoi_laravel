@extends('layouts.dashboard')

@section('content')
<div class="max-w-5xl mx-auto py-8">
    <div class="bg-white rounded-lg p-6 shadow-md">
        <h2 class="text-2xl font-bold mb-2">Analytics</h2>
        <p class="text-sm text-gray-500 mb-4">Last {{ $range }} days</p>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left border-b">
                        <th class="py-2 pr-4">Stage</th>
                        <th class="py-2 pr-4">Hits</th>
                        <th class="py-2 pr-4">Distinct sessions</th>
                        <th class="py-2 pr-4">Distinct users</th>
                        <th class="py-2">Conversion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b">
                            <td class="py-2 pr-4">{{ $row['stage'] }}</td>
                            <td class="py-2 pr-4">{{ $row['hits'] }}</td>
                            <td class="py-2 pr-4">{{ $row['distinct_sessions'] }}</td>
                            <td class="py-2 pr-4">{{ $row['distinct_users'] }}</td>
                            <td class="py-2">{{ $row['conversion_rate'] === null ? '—' : number_format($row['conversion_rate'] * 100, 1).'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
