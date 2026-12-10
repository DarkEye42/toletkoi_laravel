@extends('layouts.dashboard')

@section('content')

<div class="max-w-2xl mx-auto py-12">

    <div class="bg-white rounded-lg p-8 shadow-md">

        <h2 class="text-2xl font-bold text-gray-900 mb-6">Invitations</h2>

        <p class="text-gray-600 mb-4">Share your referral code and earn credits.</p>

        <div class="mb-6">
            <span class="text-lg font-medium text-gray-900">{{ $code->code }}</span>
            <a href="/r/{{ $code->code }}" class="text-blue-600 underline ml-2">/r/{{ $code->code }}</a>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-6">
            <div>
                <p class="text-3xl font-bold text-primary">{{ $clicks }}</p>
                <p class="text-sm text-gray-500">Link clicks</p>
            </div>
            <div>
                <p class="text-3xl font-bold text-primary">{{ $referred }}</p>
                <p class="text-sm text-gray-500">Referred users</p>
            </div>
        </div>

        <div>
            <p class="text-3xl font-bold text-primary">{{ $credits }}</p>
            <p class="text-sm text-gray-500">Credits earned</p>
        </div>

    </div>

</div>

@endsection