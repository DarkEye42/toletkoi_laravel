@extends('layouts.dashboard')

@section('title', 'Redirecting to payment')
@section('header', 'Redirecting to payment')

@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-gray-100 bg-white p-8 text-center shadow-sm">
    <p class="text-lg font-semibold text-dark">Redirecting you to the payment gateway…</p>
    <p class="mt-2 text-sm text-muted">Do not close this window.</p>

    <form id="payment-gateway-form" action="{{ $url }}" method="POST" class="hidden">
        @foreach($payload as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    </form>
</div>

<script>
    document.getElementById('payment-gateway-form').submit();
</script>
@endsection
