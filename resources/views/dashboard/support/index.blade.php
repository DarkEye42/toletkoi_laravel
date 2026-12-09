@extends('layouts.dashboard')

@section('title', 'Support')
@section('header', 'Support')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">Support</h4>
            <p class="text-sm text-muted mt-1 mb-0">Get help with your account, listings, credits or subscriptions.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <a href="{{ route('faq') }}" class="card card-hover group">
            <div class="card-body p-6">
                <div class="w-11 h-11 rounded-xl bg-primary/10 flex items-center justify-center group-hover:bg-primary/20 transition-colors">
                    <i class="material-icons text-primary">help_outline</i>
                </div>
                <h3 class="mt-3 font-bold text-sm text-dark group-hover:text-primary transition-colors">Frequently Asked Questions</h3>
                <p class="text-xs text-muted mb-0">Answers to common questions about renting and listing.</p>
            </div>
        </a>

        <a href="{{ route('contact') }}" class="card card-hover group">
            <div class="card-body p-6">
                <div class="w-11 h-11 rounded-xl bg-primary/10 flex items-center justify-center group-hover:bg-primary/20 transition-colors">
                    <i class="material-icons text-primary">mail_outline</i>
                </div>
                <h3 class="mt-3 font-bold text-sm text-dark group-hover:text-primary transition-colors">Contact Us</h3>
                <p class="text-xs text-muted mb-0">Send our team a message and we will get back to you.</p>
            </div>
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="text-base font-bold text-dark">Still need help?</h5>
            <p class="text-sm text-muted mt-1 mb-0">
                Email <a href="mailto:support@toletkoi.com" class="text-primary font-semibold hover:underline">support@toletkoi.com</a>
                and include your account email so we can find your account quickly.
            </p>
        </div>
    </div>
</div>
@endsection
