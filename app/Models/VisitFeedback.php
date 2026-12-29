<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One visitor's ratings (1 to 5) for one visit. No name or ID is stored here: the link to the visit is the only link.
class VisitFeedback extends Model
{
    protected $table = 'visit_feedback';

    protected $fillable = [
        'visitor_visit_id', 'site', 'purpose',
        'service_rating', 'courtesy_rating', 'waiting_rating', 'overall_rating', 'comment',
    ];

    // The four questions: column => question.
    public const QUESTIONS = [
        'service_rating' => 'How was the service you received?',
        'courtesy_rating' => 'How courteous were our staff?',
        'waiting_rating' => 'How was the waiting time?',
        'overall_rating' => 'Overall, how was your visit?',
    ];

    public const WORDS = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(VisitorVisit::class, 'visitor_visit_id')->withoutGlobalScope('hide_vip');
    }
}