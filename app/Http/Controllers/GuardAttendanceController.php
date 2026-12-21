<?php

namespace App\Http\Controllers;

use App\Models\Guard;
use App\Models\GuardDuty;
use App\Models\GuardShift;
use App\Models\GuardUnit;
use App\Support\GuardUnitScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Report: every officer's duties, with date, clock-in, clock-out, shift, time worked and present status.
class GuardAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $f = $this->filters($request);
        [$rows, $summary] = $this->build($f, $request->user());

        $guards = GuardUnitScope::limitGuards(Guard::orderBy('full_name'), $request->user())->get(['id', 'full_name', 'guard_number']);
        $shifts = GuardShift::orderBy('id')->get();
        $units = GuardUnitScope::limitGuards(GuardUnit::orderBy('name'), $request->user(), 'id')->get();

        return view('guard-attendance.index', compact('f', 'rows', 'summary', 'guards', 'shifts', 'units'));
    }

    public function csv(Request $request)
    {
        $f = $this->filters($request);
        [$rows] = $this->build($f, $request->user());

        $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Guard number', 'Officer', 'Unit', 'Shift', 'Deployed', 'Clock in', 'Clock out', 'Time worked', 'Status', 'Not handed back']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['date']->format('Y-m-d'), $safe($r['number']), $safe($r['name']), $r['unit'], $r['shift'], $r['post'],
                    $r['in']?->format('H:i'), $r['out']?->format('H:i'),
                    $r['minutes'] !== null ? GuardDuty::hoursLabel($r['minutes']) : '',
                    $r['status'], $safe($r['missing']),
                ]);
            }
            fclose($out);
        }, 'guard-attendance-' . $f['from'] . '-to-' . $f['to'] . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'guard_id' => 'nullable|integer',
            'shift_id' => 'nullable|integer',
            'unit_id' => 'nullable|integer',
        ], ['to.after_or_equal' => 'The "to" date cannot be before the "from" date.']);

        return [
            'from' => $request->filled('from') ? Carbon::parse($request->input('from'))->toDateString() : today()->subDays(6)->toDateString(),
            'to' => $request->filled('to') ? Carbon::parse($request->input('to'))->toDateString() : today()->toDateString(),
            'guard_id' => $request->input('guard_id'),
            'shift_id' => $request->input('shift_id'),
            'unit_id' => $request->input('unit_id'),
        ];
    }

    // The rows of the report, and a per-officer summary.
    private function build(array $f, $user): array
    {
        $query = GuardDuty::with(['officer.unit', 'post', 'shift', 'items.equipment'])
            ->whereBetween('duty_date', [$f['from'], $f['to']])
            ->when($f['guard_id'], fn ($q) => $q->where('guard_id', $f['guard_id']))
            ->when($f['shift_id'], fn ($q) => $q->where('guard_shift_id', $f['shift_id']))
            ->when($f['unit_id'], fn ($q) => $q->whereHas('officer', fn ($g) => $g->where('guard_unit_id', $f['unit_id'])))
            ->orderByDesc('duty_date')->orderBy('checked_in_at')
            ->limit(5000);
        $duties = GuardUnitScope::limitDuties($query, $user)->get();

        $rows = $duties->map(function (GuardDuty $d) {
            $missing = $d->items->filter(fn ($i) => $i->returned_at === null && $d->checked_out_at !== null)
                ->map(fn ($i) => "{$i->quantity} x {$i->label()} ({$i->not_returned_reason})")->implode('; ');

            return [
                'date' => $d->duty_date,
                'number' => $d->officer->guard_number,
                'name' => $d->officer->display_name,
                'unit' => $d->officer->unit?->name ?? '',
                'shift' => $d->shift->name,
                'post' => $d->post->label(),
                'in' => $d->checked_in_at,
                'out' => $d->checked_out_at,
                'minutes' => $d->minutesWorked(),
                'status' => $d->isOpen() ? 'Present (on duty)' : 'Present',
                'missing' => $missing,
                'guard_id' => $d->guard_id,
            ];
        });

        // Looking at a single day: officers with no duty that day are shown as Absent.
        if ($f['from'] === $f['to'] && ! $f['shift_id']) {
            $presentIds = $duties->pluck('guard_id')->unique()->all();
            $absentQuery = Guard::with('unit')->where('is_active', true)
                ->when($f['guard_id'], fn ($q) => $q->where('id', $f['guard_id']))
                ->when($f['unit_id'], fn ($q) => $q->where('guard_unit_id', $f['unit_id']))
                ->whereNotIn('id', $presentIds)
                ->orderBy('serial_no')->orderBy('full_name');
            $absent = GuardUnitScope::limitGuards($absentQuery, $user)->get();

            foreach ($absent as $g) {
                $rows->push([
                    'date' => Carbon::parse($f['from']), 'number' => $g->guard_number, 'name' => $g->display_name, 'unit' => $g->unit?->name ?? '',
                    'shift' => '', 'post' => '', 'in' => null, 'out' => null, 'minutes' => null,
                    'status' => 'Absent', 'missing' => '', 'guard_id' => $g->id,
                ]);
            }
        }

        $summary = $rows->where('status', '!=', 'Absent')->groupBy('guard_id')->map(fn ($g) => [
            'name' => $g->first()['name'],
            'number' => $g->first()['number'],
            'days' => $g->map(fn ($r) => $r['date']->toDateString())->unique()->count(),
            'minutes' => (int) $g->sum('minutes'),
        ])->sortBy('name')->values();

        return [$rows->values(), $summary];
    }
}