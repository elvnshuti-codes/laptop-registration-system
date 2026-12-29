@extends('feedback.layout')

@section('content')
<h1 class="h4 mb-1">How was your visit?</h1>
<p class="text-muted">It takes about one minute. Please rate each point from 1 (poor) to 5 (excellent).</p>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('feedback.store', $token) }}" id="feedback-form">
    @csrf

    @foreach ($questions as $column => $question)
        <div class="mb-4">
            <div class="fw-semibold mb-2">{{ $question }}</div>
            <div class="rating d-flex gap-2 justify-content-between">
                @foreach ($words as $value => $word)
                    <div class="flex-fill text-center">
                        <input type="radio" class="btn-check" name="{{ $column }}" id="{{ $column }}_{{ $value }}" value="{{ $value }}"
                               @checked((int) old($column) === $value) required>
                        <label class="btn btn-outline-primary w-100" for="{{ $column }}_{{ $value }}">{{ $value }}</label>
                    </div>
                @endforeach
            </div>
            <div class="rating-words mt-1"><span>{{ $words[1] }}</span><span>{{ $words[5] }}</span></div>
        </div>
    @endforeach

    <div class="mb-4">
        <label for="comment" class="form-label fw-semibold">Anything else you would like to tell us? <span class="text-muted fw-normal">(optional)</span></label>
        <textarea id="comment" name="comment" rows="4" maxlength="500" class="form-control" placeholder="Please do not write ID or phone numbers.">{{ old('comment') }}</textarea>
    </div>

    <button type="submit" id="send" class="btn btn-lg w-100 text-white" style="background:#084090">Send feedback</button>
</form>

<script>
    // One tap, one answer: the button is switched off once sent.
    document.getElementById('feedback-form').addEventListener('submit', function () {
        var b = document.getElementById('send'); b.disabled = true; b.textContent = 'Sending...';
    });
</script>
@endsection