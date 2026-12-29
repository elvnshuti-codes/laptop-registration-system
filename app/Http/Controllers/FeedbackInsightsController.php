<?php

namespace App\Http\Controllers;

use App\Models\VisitFeedback;
use App\Models\VisitorVisit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

// Visitor feedback insights for receptionists and managers: scores, trends, weak points and comments.
class FeedbackInsightsController extends Controller
{
    private const PRESETS = [
        'last30' => 'Last 30 days',
        'month' => 'This month',
        'quarter' => 'This quarter',
        'year' => 'This year',
        'custom' => 'Custom dates',
    ];

    // The area permission that lets a person see each site's data.
    private const SITE_PERMISSIONS = [
        'standard_house' => 'view standard house data',
        'sample_house' => 'view sample house data',
        'rig' => 'view rig data',
    ];

    private const SITE_LABELS = ['standard_house' => 'Standard House', 'sample_house' => 'Sample House', 'rig' => 'Rig'];

    private const ADVICE = [
        'service_rating' => 'Review how visitors are handled at each step and who they are sent to.',
        'courtesy_rating' => 'Brief staff on greeting and courtesy at the counters.',
        'waiting_rating' => 'Look at queues and hand-overs between Gate, Reception and Entry. The visit timeline in Visitor records shows where the time is lost.',
    ];

    public function index(Request $request)
    {
        $f = $this->filters($request);

        return view('feedback-insights.index', $this->build($f) + [
            'f' => $f,
            'presets' => self::PRESETS,
            'siteLabels' => self::SITE_LABELS,
            'allowedSites' => $this->allowedSites(),
            'questions' => VisitFeedback::QUESTIONS,
            'words' => VisitFeedback::WORDS,
            'csvQuery' => array_filter([
                'preset' => 'custom',
                'from' => $f['from']->format('Y-m-d'),
                'to' => $f['to']->format('Y-m-d'),
                'area' => $f['area'],
            ]),
        ]);
    }

    public function csv(Request $request)
    {
        $f = $this->filters($request);
        $rows = $this->query($f['sites'], $f['from'], $f['to'])->with('visit:id,visit_code')->orderBy('created_at')->get();
        $filename = "unbs-feedback-{$f['from']->format('Ymd')}-{$f['to']->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Site', 'Purpose', 'Visit code', 'Service', 'Courtesy', 'Waiting time', 'Overall', 'Comment']);

            foreach ($rows as $r) {
                fputcsv($out, array_map(fn ($v) => $this->safe($v), [
                    $r->created_at->format('Y-m-d H:i'),
                    self::SITE_LABELS[$r->site] ?? $r->site,
                    $r->purpose,
                    $r->visit?->visit_code,
                    $r->service_rating, $r->courtesy_rating, $r->waiting_rating, $r->overall_rating,
                    $r->comment,
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---- Filters ---------------------------------------------------------------------------

    // The sites this person may see (the Administrator sees all).
    private function allowedSites(): array
    {
        $user = auth()->user();

        return array_values(array_filter(
            array_keys(self::SITE_PERMISSIONS),
            fn ($site) => $user->can(self::SITE_PERMISSIONS[$site])
        ));
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'preset' => 'nullable|in:' . implode(',', array_keys(self::PRESETS)),
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'area' => 'nullable|string|max:30',
        ]);

        $now = now();
        $preset = $request->input('preset', 'last30');

        [$from, $to] = match ($preset) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'quarter' => [$now->copy()->startOfQuarter(), $now->copy()->endOfDay()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('from', $now->copy()->subDays(29)->toDateString()))->startOfDay(),
                Carbon::parse($request->input('to', $now->toDateString()))->endOfDay(),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $allowed = $this->allowedSites();
        $area = $request->input('area');
        $sites = ($area && in_array($area, $allowed, true)) ? [$area] : $allowed;

        return [
            'preset' => array_key_exists($preset, self::PRESETS) ? $preset : 'last30',
            'from' => $from,
            'to' => $to,
            'area' => ($area && in_array($area, $allowed, true)) ? $area : null,
            'sites' => $sites,
        ];
    }

    private function query(array $sites, Carbon $from, Carbon $to)
    {
        return VisitFeedback::query()->whereIn('site', $sites)->whereBetween('created_at', [$from, $to]);
    }

    // ---- Figures ---------------------------------------------------------------------------

    private function average(Collection $rows, string $column): ?float
    {
        return $rows->isEmpty() ? null : round((float) $rows->avg($column), 2);
    }

    private function build(array $f): array
    {
        $rows = $this->query($f['sites'], $f['from'], $f['to'])->with('visit:id,visit_code')->get();
        $n = $rows->count();

        $averages = [];
        foreach (array_keys(VisitFeedback::QUESTIONS) as $column) {
            $averages[$column] = $this->average($rows, $column);
        }

        $distribution = [];
        foreach (range(1, 5) as $score) {
            $distribution[$score] = $rows->where('overall_rating', $score)->count();
        }

        // Answers per visits that checked out in the same period.
        $checkedOut = VisitorVisit::whereIn('site', $f['sites'])->whereBetween('gate_checked_out_at', [$f['from'], $f['to']])->count();
        $rate = $checkedOut > 0 ? min(100, (int) round($n / $checkedOut * 100)) : null;

        $lowCount = $rows->where('overall_rating', '<=', 2)->count();

        // The period just before this one, the same length, to see the direction.
        $seconds = max(1, $f['from']->diffInSeconds($f['to']));
        $prevTo = $f['from']->copy()->subSecond();
        $prevFrom = $prevTo->copy()->subSeconds($seconds);
        $prevRows = $this->query($f['sites'], $prevFrom, $prevTo)->get(['overall_rating']);
        $prevAverage = $this->average($prevRows, 'overall_rating');

        // Trend: by week for a short range, by month for a long one.
        $byWeek = $f['from']->diffInDays($f['to']) <= 100;
        $cursor = $byWeek ? $f['from']->copy()->startOfWeek() : $f['from']->copy()->startOfMonth();
        $buckets = [];
        while ($cursor->lte($f['to'])) {
            $buckets[$byWeek ? $cursor->format('Y-m-d') : $cursor->format('Y-m')] = [
                'label' => $byWeek ? $cursor->format('d M') : $cursor->format('M Y'), 'n' => 0, 'sum' => 0,
            ];
            $byWeek ? $cursor->addWeek() : $cursor->addMonth();
        }
        foreach ($rows as $row) {
            $key = $byWeek ? $row->created_at->copy()->startOfWeek()->format('Y-m-d') : $row->created_at->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['n']++;
                $buckets[$key]['sum'] += $row->overall_rating;
            }
        }
        $trend = array_values(array_map(fn ($b) => $b + ['avg' => $b['n'] ? round($b['sum'] / $b['n'], 2) : null], $buckets));

        $bySite = $rows->groupBy('site')->map(fn ($g, $site) => [
            'label' => self::SITE_LABELS[$site] ?? $site, 'n' => $g->count(), 'avg' => $this->average($g, 'overall_rating'),
        ])->sortBy('label')->values();

        $byPurpose = $rows->groupBy(fn ($r) => $r->purpose ?: 'Not stated')->map(fn ($g, $purpose) => [
            'label' => $purpose, 'n' => $g->count(), 'avg' => $this->average($g, 'overall_rating'),
        ])->sortBy('avg')->values();

        $lowest = $rows->filter(fn ($r) => min($r->service_rating, $r->courtesy_rating, $r->waiting_rating, $r->overall_rating) <= 2)
            ->sortBy([['overall_rating', 'asc'], ['created_at', 'desc']])->take(20)->values();

        $comments = $rows->filter(fn ($r) => filled($r->comment))->sortByDesc('created_at')->take(20)->values();

        $data = [
            'n' => $n,
            'averages' => $averages,
            'distribution' => $distribution,
            'checkedOut' => $checkedOut,
            'rate' => $rate,
            'lowCount' => $lowCount,
            'prevAverage' => $prevAverage,
            'prevCount' => $prevRows->count(),
            'trend' => $trend,
            'trendUnit' => $byWeek ? 'week' : 'month',
            'bySite' => $bySite,
            'byPurpose' => $byPurpose,
            'lowest' => $lowest,
            'comments' => $comments,
        ];

        $data['advice'] = $this->advice($data);

        return $data;
    }

    // Plain-language reading of the figures. Each line is [level, text]: good, warn or info.
    private function advice(array $d): array
    {
        $n = $d['n'];
        $out = [];

        if ($n === 0) {
            return [['info', 'No answers yet in this period. When visitors scan the QR code or open the link in their SMS, the scores and advice appear here.']];
        }

        if ($n < 5) {
            $out[] = ['info', "Only {$n} " . ($n === 1 ? 'answer' : 'answers') . ' so far. Treat these figures as early signs, not conclusions.'];
        }

        $averages = $d['averages'];
        $overall = $averages['overall_rating'];

        // The weakest of the three specific points.
        $specific = array_intersect_key($averages, array_flip(['service_rating', 'courtesy_rating', 'waiting_rating']));
        asort($specific);
        $weakCol = array_key_first($specific);
        $weak = $specific[$weakCol];
        $others = array_values(array_diff_key($specific, [$weakCol => true]));
        $otherMean = $others ? array_sum($others) / count($others) : $weak;

        if ($n >= 3 && ($weak < 3.5 || $otherMean - $weak >= 0.4)) {
            $label = strtolower(rtrim(VisitFeedback::QUESTIONS[$weakCol], '?'));
            $out[] = ['warn', 'The lowest-scored point is "' . $label . '" (average ' . number_format($weak, 1) . ' of 5). ' . self::ADVICE[$weakCol]];
        }

        if ($d['prevAverage'] !== null && $d['prevCount'] >= 3 && $n >= 3) {
            $diff = round($overall - $d['prevAverage'], 1);
            if ($diff <= -0.3) {
                $out[] = ['warn', 'The overall score fell by ' . number_format(abs($diff), 1) . ' compared with the previous period (' . number_format($d['prevAverage'], 1) . ' to ' . number_format($overall, 1) . '). Check what changed.'];
            } elseif ($diff >= 0.3) {
                $out[] = ['good', 'The overall score rose by ' . number_format($diff, 1) . ' compared with the previous period (' . number_format($d['prevAverage'], 1) . ' to ' . number_format($overall, 1) . ').'];
            }
        }

        if ($n >= 5 && $d['lowCount'] / $n >= 0.15) {
            $out[] = ['warn', round($d['lowCount'] / $n * 100) . '% of visitors rated their visit 1 or 2. Read the low-rated visits below and follow up where there is a comment.'];
        }

        foreach ($d['byPurpose'] as $p) {
            if ($p['n'] >= 3 && $p['avg'] < 3.5) {
                $out[] = ['warn', 'Visitors who came for "' . $p['label'] . '" rate their visit lower than average (' . number_format($p['avg'], 1) . ' from ' . $p['n'] . ' answers).'];
            }
        }

        $sites = $d['bySite']->filter(fn ($s) => $s['n'] >= 3)->values();
        if ($sites->count() >= 2) {
            $best = $sites->sortByDesc('avg')->first();
            $worst = $sites->sortBy('avg')->first();
            if ($best['avg'] - $worst['avg'] >= 0.5) {
                $out[] = ['warn', $worst['label'] . ' scores ' . number_format($best['avg'] - $worst['avg'], 1) . ' lower than ' . $best['label'] . '. See what ' . $best['label'] . ' does differently.'];
            }
        }

        if ($d['checkedOut'] >= 20 && $d['rate'] !== null && $d['rate'] < 15) {
            $out[] = ['info', 'Only ' . $d['rate'] . ' in every 100 visitors who left gave feedback. Remind officers to point visitors to the QR code on the ticket.'];
        }

        if ($out === [] || (count($out) === 1 && $out[0][0] === 'info' && $overall >= 4)) {
            $out[] = ['good', 'Scores are healthy: the overall average is ' . number_format($overall, 1) . ' of 5 and no point stands out as weak.'];
        }

        return $out;
    }

    // Stops a spreadsheet from running a typed value as a formula.
    private function safe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}