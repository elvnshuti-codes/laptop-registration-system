@extends('layouts.app')

@section('title', 'End of shift')

@section('content')
@php
    $missing = $duty->items->filter(fn ($item) => $item->returned_at === null);
@endphp
<div class="row justify-content-center">
<div class="col-lg-7">
    <div class="card shadow-sm border-0 text-center">
        <div class="card-body py-5">
            <div class="display-6 fw-bold text-success mb-2">Shift ended</div>
            <h3 class="mb-1">Thank you, {{ $duty->officer->display_name }}.</h3>
            <p class="fs-5 text-muted mb-3">Your shift is over. Travel safely and see you next time.</p>

            <div class="text-muted">
                {{ $duty->post->label() }} &middot; {{ $duty->shift->name }} shift<br>
                {{ $duty->checked_in_at->format('H:i') }} to {{ $duty->checked_out_at->format('H:i') }}
                ({{ \App\Models\GuardDuty::hoursLabel($duty->minutesWorked()) }})
            </div>

            @if ($missing->isNotEmpty())
                <div class="alert alert-warning text-start mt-4 mb-0">
                    <div class="fw-semibold">Not handed back</div>
                    @foreach ($missing as $item)
                        <div>{{ $item->quantity }} &times; {{ $item->label() }}@if ($item->seal_numbers) (seal {{ $item->seal_numbers }})@endif: {{ $item->not_returned_reason }}</div>
                    @endforeach
                </div>
            @elseif ($duty->items->isNotEmpty())
                <div class="text-success mt-3">All weapons and tools handed back.</div>
            @endif

            <a href="{{ route('guarddesk.index') }}" class="btn btn-primary btn-lg mt-4">Next officer</a>
        </div>
    </div>
</div>
</div>
@endsection