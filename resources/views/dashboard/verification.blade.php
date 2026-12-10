@extends('layouts.dashboard')
@section('title', 'Verification')
@section('header', 'Account Verification ')

@section('content')
<div class="max-w-3xl space-y-8">
    {{-- Verification Status --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-dark">Verification Status</h3>
        @if($verifications->count())
            <div class="mt-4 space-y-3">
                @foreach($verifications as $v)
                    @if($v->verificationType->kind === VerificationType::KIND_TIER)
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 p-3">
                            <div>
                                <p class="font-medium text-dark">{{ $v->verificationType?->name }}</p>
                                <p class="text-xs text-muted">Evidence pending submission</p>
                            </div>
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium bg-yellow-50 text-yellow-700">
                                pending
                            </span>
                        </div>
                    @else
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 p-3">
                            <div>
                                <p class="font-medium text-dark">{{ $v->verificationType?->name }}</p>
                                <p class="text-xs text-muted">Submitted {{ $v->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium
                                {{ $v->status === 'approved' ? 'bg-green-50 text-green-700' : '' }}
                                {{ $v->status === 'pending' ? 'bg-yellow-50 text-yellow-700' : '' }}
                                {{ $v->status === 'rejected' ? 'bg-red-50 text-red-700' : '' }}">
                                {{ ucfirst($v->status) }}
                            </span>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <p class="mt-4 text-sm text-muted">No verification requests submitted yet.</p>
        @endif
    </div>

    {{-- Submit New --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-dark">Submit Verification Document</h3>
        <form action="{{ route('dashboard.verification.submit') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700">Verification Type *</label>
                <select name="verification_type_id" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                    <option value="">Select Type</option>
                    @foreach($verificationTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Upload Document * (JPG, PNG, or PDF, max 10MB)</label>
                <input type="file" name="document" required accept="image/*,.pdf"
                       class="mt-1 block w-full text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary hover:file:bg-emerald-100">
            </div>
            <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-primary-dark transition">Submit for Review</button>
        </form>
    </div>

    {{-- Evidence Upload for Tier Verifications --}}
    @if (auth()->check())
        @foreach ($verifications as $v)
            @if ($v->verificationType->kind === 'tier' && $v->status === 'pending')
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 mt-6">
                    <h3 class="text-lg font-semibold text-dark">Evidence Upload</h3>
                    <p class="text-sm text-muted">Upload required documents for {{ $v->verificationType->name }} verification</p>
                    <form action="{{ route('dashboard.verification.evidence', $v->id) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="verification_id" value="{{ $v->id }}">

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Upload Documents * (JPG, PNG, PDF max 5MB each)</label>
                            <input type="file" name="documents[]" multiple accept="image/*,.pdf"
                                   class="mt-1 block w-full text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary hover:file:bg-emerald-100">
                        </div>

                        <div id="geolocation-container" class="mt-4 hidden">
                            <label class="block text-sm font-medium text-gray-700">Geolocation (optional)</label>
                            <button type="button" id="get-location-btn" class="rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-600 hover:bg-gray-200 transition">
                                Get Current Location
                            </button>
                            <input type="hidden" name="geo_lat" id="geo_lat">
                            <input type="hidden" name="geo_lng" id="geo_lng">
                            <input type="text" name="geo_address" class="mt-2 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20" placeholder="Address (optional)">
                        </div>

                        <script>
                            document.getElementById('get-location-btn').addEventListener('click', function() {
                                if (navigator.geolocation) {
                                    navigator.geolocation.getCurrentPosition(function(position) {
                                        document.getElementById('geo_lat').value = position.coords.latitude;
                                        document.getElementById('geo_lng').value = position.coords.longitude;
                                        document.getElementById('geolocation-container').classList.remove('hidden');
                                    }, function(error) {
                                        console.error('Geolocation error:', error);
                                    });
                                } else {
                                    alert('Geolocation is not supported by this browser.');
                                }
                            });
                        </script>

                        <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-primary-dark transition">Submit Evidence</button>
                    </form>
                </div>
            @endif
        @endforeach
    @endif
</div>
@endsection
