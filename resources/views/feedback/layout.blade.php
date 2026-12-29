<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Tell us about your visit') - UNBS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f4f9; }
        .fb-card { max-width: 560px; margin: 0 auto; }
        .fb-head { border-bottom: 3px solid #fcd116; }
        .fb-head img { height: 44px; }
        .fb-org { font-weight: 700; color: #084090; line-height: 1.1; }
        .rating .btn { padding: .6rem 0; font-size: 1.15rem; font-weight: 600; }
        .rating-words { font-size: .75rem; color: #6c757d; display: flex; justify-content: space-between; }
        .btn-check:checked + .btn-outline-primary { background: #084090; border-color: #084090; color: #fff; }
        .btn-outline-primary { color: #084090; border-color: #084090; }
    </style>
</head>
<body>
<div class="container py-3 py-md-5">
    <div class="fb-card">
        <div class="bg-white shadow-sm rounded-3 overflow-hidden">
            <div class="fb-head d-flex align-items-center gap-3 p-3">
                <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
                <div>
                    <div class="fb-org">Uganda National Bureau of Standards</div>
                    <div class="small text-muted">@yield('subtitle', 'Visitor feedback')</div>
                </div>
            </div>
            <div class="p-3 p-md-4">
                @yield('content')
            </div>
        </div>
        <div class="text-center small text-muted mt-3">@yield('footer', 'Your answers are used only to improve our service.')</div>
    </div>
</div>
</body>
</html>