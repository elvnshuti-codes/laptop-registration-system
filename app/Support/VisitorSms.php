<?php

namespace App\Support;

use App\Models\VisitorVisit;
use Carbon\Carbon;

// Text messages to visitors. English for now: every sentence is built here, so other languages can be added in one place.
// Visitors without a mobile number, and VIP visits, get nothing. A failed SMS never stops a check-in or check-out.
class VisitorSms
{
    public static function checkedIn(VisitorVisit $visit): void
    {
        self::send($visit, function (VisitorVisit $v) {
            return 'UNBS: Welcome, ' . $v->name . '. Visit ' . $v->visit_code
                . '. Checked in at ' . self::place($v) . ' on ' . Carbon::parse($v->gate_checked_in_at)->format('d M Y H:i')
                . '. Purpose: ' . $v->purpose . ($v->purpose_other ? ' (' . $v->purpose_other . ')' : '')
                . '. Visitor card ' . $v->visitor_card_number . '. Please return the card when you leave.'
                . self::link($v, ' After your visit, tell us how we did: ');
        });
    }

    public static function checkedOut(VisitorVisit $visit): void
    {
        self::send($visit, function (VisitorVisit $v) {
            $minutes = (int) abs(Carbon::parse($v->gate_checked_in_at)->diffInMinutes(Carbon::parse($v->gate_checked_out_at)));

            return 'UNBS: Thank you for visiting, ' . $v->name . '. You checked out on '
                . Carbon::parse($v->gate_checked_out_at)->format('d M Y H:i') . ' after ' . intdiv($minutes, 60) . ' h ' . ($minutes % 60)
                . ' min (visit ' . $v->visit_code . ').'
                . self::link($v, ' Tell us how we did (1 minute): ');
        });
    }

    // The visitor's private feedback link, when the visit has one.
    private static function link(VisitorVisit $visit, string $lead): string
    {
        $url = $visit->feedbackUrl();

        return $url ? $lead . $url : '';
    }

    private static function place(VisitorVisit $visit): string
    {
        return $visit->site === 'rig' ? 'the Rig' : 'the Main Gate';
    }

    private static function send(VisitorVisit $visit, callable $text): void
    {
        try {
            if ($visit->is_vip) {
                return;
            }

            $phone = Phone::normalize($visit->visitor_mobile_number);
            if ($phone === null) {
                return;
            }

            Sms::send($phone, $text($visit));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}