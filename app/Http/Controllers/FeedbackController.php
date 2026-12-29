<?php

namespace App\Http\Controllers;

use App\Models\VisitFeedback;
use App\Models\VisitorVisit;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

// The public feedback page. No sign-in: the long random token in the link is the key, so it shows nothing personal.
class FeedbackController extends Controller
{
    // The link works for 7 days after the visitor checks out.
    private const OPEN_DAYS = 7;

    // Why the form is not shown, or null when it can be filled in.
    private function problem(?VisitorVisit $visit): ?array
    {
        if (! $visit) {
            return ['invalid', 'This link is not valid. Please check the link in your message.'];
        }
        if (! $visit->gate_checked_out_at) {
            return ['wait', 'Thank you for visiting UNBS. This page opens when your visit ends. Please come back after you have checked out.'];
        }
        if ($visit->feedback()->exists()) {
            return ['done', 'Your feedback has been received.'];
        }
        if (Carbon::parse($visit->gate_checked_out_at)->lt(now()->subDays(self::OPEN_DAYS))) {
            return ['expired', 'This feedback link has expired.'];
        }

        return null;
    }

    private function find(string $token): ?VisitorVisit
    {
        // VIP visits are hidden by the model's scope, so they never reach this page.
        return VisitorVisit::where('feedback_token', $token)->first();
    }

    public function show(string $token)
    {
        $visit = $this->find($token);

        if ($problem = $this->problem($visit)) {
            return response()->view('feedback.message', ['kind' => $problem[0], 'text' => $problem[1]], $problem[0] === 'invalid' ? 404 : 200);
        }

        return view('feedback.form', [
            'token' => $token,
            'questions' => VisitFeedback::QUESTIONS,
            'words' => VisitFeedback::WORDS,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $visit = $this->find($token);

        if ($this->problem($visit)) {
            return redirect()->route('feedback.show', $token);
        }

        $rules = ['comment' => 'nullable|string|max:500'];
        foreach (array_keys(VisitFeedback::QUESTIONS) as $column) {
            $rules[$column] = 'required|integer|between:1,5';
        }

        $data = $request->validate($rules, [
            '*.required' => 'Please choose a rating for every question.',
            '*.between' => 'Please choose a rating from 1 to 5.',
        ]);

        try {
            VisitFeedback::create([
                'visitor_visit_id' => $visit->id,
                'site' => $visit->site,
                'purpose' => $visit->purpose,
                'service_rating' => $data['service_rating'],
                'courtesy_rating' => $data['courtesy_rating'],
                'waiting_rating' => $data['waiting_rating'],
                'overall_rating' => $data['overall_rating'],
                'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
            ]);
        } catch (QueryException $e) {
            // A double tap: the first answer was already saved.
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
        }

        return redirect()->route('feedback.show', $token);
    }
}