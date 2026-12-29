@extends('feedback.layout')

@section('title', 'Visitor feedback')

@section('content')
<div class="text-center py-4">
    @if ($kind === 'done')
        <div class="display-4 mb-2">&#10003;</div>
        <h1 class="h4">Thank you</h1>
    @elseif ($kind === 'wait')
        <h1 class="h4">Almost there</h1>
    @else
        <h1 class="h4">Visitor feedback</h1>
    @endif
    <p class="text-muted mb-0">{{ $text }}</p>
</div>
@endsection